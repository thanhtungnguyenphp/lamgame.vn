<?php

namespace App\Http\Controllers\Api\AiManage;

use App\Http\Controllers\Controller;
use App\Models\AiPromptTemplate;
use App\Models\AiToolHistory;
use App\Services\AI\AiChatContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Webkul\Customer\Models\Customer;

/**
 * T-019: read customer AI data for support, hide abusive results, delete conversations on request,
 * and usage statistics. Chat content is personal data: these endpoints are only behind the admin API key.
 */
class AiManageDataController extends Controller
{
    use RespondsForManage;

    public function __construct(private AiChatContextService $contextService) {}

    /**
     * GET /customers/{id}/assets: what the customer can attach as context (descriptions only, no files or links).
     */
    public function customerAssets(int $id): JsonResponse
    {
        if (! Customer::whereKey($id)->exists()) {
            return $this->fail('Không tìm thấy khách hàng.', 404);
        }

        return $this->ok($this->contextService->assetsFor($id));
    }

    /**
     * GET /sessions?customer_id=&from=&to=&status=&page=&per_page=
     */
    public function sessionIndex(Request $request): JsonResponse
    {
        $f = $this->check($request->query(), [
            'customer_id' => ['nullable', 'integer'],
            'from'        => ['nullable', 'date'],
            'to'          => ['nullable', 'date'],
            'status'      => ['nullable', 'in:ok,has_failed'],
            'per_page'    => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = AiToolHistory::query()
            ->where('tool_type', 'chat')
            ->whereNotNull('session_id')
            ->selectRaw('customer_id, session_id, MIN(id) as first_id, COUNT(*) as message_count,
                SUM(status = \'failed\') as failed_count, SUM(COALESCE(tokens_input, 0)) as tokens_input,
                SUM(COALESCE(tokens_output, 0)) as tokens_output, SUM(COALESCE(cost_usd, 0)) as cost_usd,
                GROUP_CONCAT(DISTINCT model_used ORDER BY model_used SEPARATOR \',\') as models,
                MIN(created_at) as started_at, MAX(created_at) as last_message_at')
            ->groupBy('customer_id', 'session_id')
            ->orderByDesc('last_message_at');

        if (isset($f['customer_id'])) {
            $query->where('customer_id', $f['customer_id']);
        }
        if (! empty($f['from'])) {
            $query->where('created_at', '>=', Carbon::parse($f['from'])->startOfDay());
        }
        if (! empty($f['to'])) {
            $query->where('created_at', '<=', Carbon::parse($f['to'])->endOfDay());
        }
        if (($f['status'] ?? null) === 'has_failed') {
            $query->havingRaw('failed_count > 0');
        } elseif (($f['status'] ?? null) === 'ok') {
            $query->havingRaw('failed_count = 0');
        }

        $page = $query->paginate((int) ($f['per_page'] ?? 20));
        $titles = AiToolHistory::whereIn('id', collect($page->items())->pluck('first_id'))->pluck('prompt', 'id');
        $emails = Customer::whereIn('id', collect($page->items())->pluck('customer_id'))->pluck('email', 'id');

        $items = collect($page->items())->map(fn ($r) => [
            'session_id'      => $r->session_id,
            'customer_id'     => (int) $r->customer_id,
            'customer_email'  => $emails[$r->customer_id] ?? null,
            'title'           => \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', (string) ($titles[$r->first_id] ?? ''))), 80),
            'message_count'   => (int) $r->message_count,
            'failed_count'    => (int) $r->failed_count,
            'tokens_input'    => (int) $r->tokens_input,
            'tokens_output'   => (int) $r->tokens_output,
            'cost_usd'        => round((float) $r->cost_usd, 6),
            'models'          => array_values(array_filter(explode(',', (string) $r->models))),
            'started_at'      => Carbon::parse($r->started_at)->toIso8601String(),
            'last_message_at' => Carbon::parse($r->last_message_at)->toIso8601String(),
        ])->all();

        return $this->ok($items, 200, ['meta' => $this->meta($page)]);
    }

    /**
     * GET /sessions/{sessionId}: full conversation for support.
     */
    public function sessionShow(string $sessionId): JsonResponse
    {
        $rows = AiToolHistory::where('tool_type', 'chat')->where('session_id', $sessionId)->orderBy('id')->get();
        if ($rows->isEmpty()) {
            return $this->fail('Không tìm thấy cuộc trò chuyện.', 404);
        }

        $customerId = $rows->first()->customer_id;

        return $this->ok([
            'session_id'     => $sessionId,
            'customer_id'    => $customerId,
            'customer_email' => Customer::whereKey($customerId)->value('email'),
            'messages'       => $rows->map(fn ($r) => [
                'id'            => $r->id,
                'prompt'        => $r->prompt,
                'response'      => $r->response,
                'status'        => $r->status,
                'error_message' => $r->error_message,
                'model_used'    => $r->model_used,
                'tokens_input'  => $r->tokens_input,
                'tokens_output' => $r->tokens_output,
                'cost_usd'      => $r->cost_usd !== null ? (float) $r->cost_usd : null,
                'duration_ms'   => $r->duration_ms,
                'metadata'      => $r->metadata,
                'created_at'    => $r->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    /**
     * DELETE /sessions/{sessionId}: e.g. when the customer asks to delete their data.
     */
    public function sessionDestroy(Request $request, string $sessionId): JsonResponse
    {
        $rows = AiToolHistory::where('tool_type', 'chat')->where('session_id', $sessionId);
        $customerIds = (clone $rows)->distinct()->pluck('customer_id');
        $deleted = $rows->delete();

        if ($deleted === 0) {
            return $this->fail('Không tìm thấy cuộc trò chuyện.', 404);
        }

        foreach ($customerIds as $customerId) {
            Cache::forget('ai_chat:'.$customerId.':'.$sessionId);
        }

        $this->audit($request, 'session.delete', 'session:'.$sessionId, ['rows' => $deleted, 'customers' => $customerIds->all()]);

        return $this->ok(['deleted' => $deleted]);
    }

    /**
     * GET /results?customer_id=&tool_type=&is_hidden=&page=: AI results other than chat.
     */
    public function resultIndex(Request $request): JsonResponse
    {
        $f = $this->check($request->query(), [
            'customer_id' => ['nullable', 'integer'],
            'tool_type'   => ['nullable', 'string', 'max:40'],
            'is_hidden'   => ['nullable', 'boolean'],
            'status'      => ['nullable', 'in:pending,completed,failed'],
            'per_page'    => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = AiToolHistory::where('tool_type', '!=', 'chat')->latest('id');
        foreach (['customer_id', 'tool_type', 'status'] as $key) {
            if (isset($f[$key])) {
                $query->where($key, $f[$key]);
            }
        }
        if (isset($f['is_hidden'])) {
            $query->where('is_hidden', (bool) $f['is_hidden']);
        }

        $page = $query->paginate((int) ($f['per_page'] ?? 20), [
            'id', 'customer_id', 'tool_type', 'model_used', 'prompt', 'response', 'status', 'is_hidden', 'cost_usd', 'created_at',
        ]);

        $items = collect($page->items())->map(fn ($r) => [
            'id'          => $r->id,
            'customer_id' => $r->customer_id,
            'tool_type'   => $r->tool_type,
            'model_used'  => $r->model_used,
            'prompt'      => \Illuminate\Support\Str::limit((string) $r->prompt, 300),
            'response'    => \Illuminate\Support\Str::limit((string) $r->response, 500),
            'status'      => $r->status,
            'is_hidden'   => $r->is_hidden,
            'cost_usd'    => $r->cost_usd !== null ? (float) $r->cost_usd : null,
            'created_at'  => $r->created_at?->toIso8601String(),
        ])->all();

        return $this->ok($items, 200, ['meta' => $this->meta($page)]);
    }

    /**
     * POST /results/{id}/hide  {"hidden": true|false}: hide from the customer's asset picker.
     */
    public function resultHide(Request $request, int $id): JsonResponse
    {
        $result = AiToolHistory::where('tool_type', '!=', 'chat')->find($id);
        if (! $result) {
            return $this->fail('Không tìm thấy kết quả AI.', 404);
        }

        $data = $this->check($this->body($request), ['hidden' => ['sometimes', 'boolean']]);
        $result->update(['is_hidden' => (bool) ($data['hidden'] ?? true)]);
        $this->audit($request, 'result.hide', 'result:'.$id, ['is_hidden' => $result->is_hidden]);

        return $this->ok(['id' => $id, 'is_hidden' => $result->is_hidden]);
    }

    /**
     * GET /stats?from=&to=  (default: last 30 days, max 366 days)
     */
    public function stats(Request $request): JsonResponse
    {
        $f = $this->check($request->query(), [
            'from' => ['nullable', 'date'],
            'to'   => ['nullable', 'date'],
        ]);

        $to = isset($f['to']) ? Carbon::parse($f['to'])->endOfDay() : now()->endOfDay();
        $from = isset($f['from']) ? Carbon::parse($f['from'])->startOfDay() : $to->copy()->subDays(29)->startOfDay();
        if ($from->gt($to) || $from->diffInDays($to) > 366) {
            return $this->fail('Khoảng ngày không hợp lệ (from <= to, tối đa 366 ngày).', 422);
        }

        $base = fn () => AiToolHistory::whereBetween('created_at', [$from, $to]);

        $totals = $base()->selectRaw('COUNT(*) as requests, SUM(status = \'completed\') as completed, SUM(status = \'failed\') as failed,
            COUNT(DISTINCT customer_id) as users, SUM(COALESCE(tokens_input, 0)) as tokens_input,
            SUM(COALESCE(tokens_output, 0)) as tokens_output, SUM(COALESCE(cost_usd, 0)) as cost_usd')->first();

        $requests = (int) $totals->requests;

        $byDay = $base()->selectRaw('DATE(created_at) as date, COUNT(*) as requests, SUM(status = \'failed\') as failed,
                COUNT(DISTINCT customer_id) as users, SUM(COALESCE(cost_usd, 0)) as cost_usd')
            ->groupByRaw('DATE(created_at)')->orderBy('date')->get()
            ->map(fn ($r) => ['date' => (string) $r->date, 'requests' => (int) $r->requests, 'failed' => (int) $r->failed,
                'users' => (int) $r->users, 'cost_usd' => round((float) $r->cost_usd, 6)]);

        $byTool = $base()->selectRaw('tool_type, COUNT(*) as requests, SUM(status = \'failed\') as failed, SUM(COALESCE(cost_usd, 0)) as cost_usd')
            ->groupBy('tool_type')->orderByDesc('requests')->get()
            ->map(fn ($r) => ['tool_type' => $r->tool_type, 'requests' => (int) $r->requests, 'failed' => (int) $r->failed,
                'cost_usd' => round((float) $r->cost_usd, 6)]);

        $byModel = $base()->where('status', 'completed')
            ->selectRaw('model_used, COUNT(*) as requests, SUM(COALESCE(tokens_input, 0)) as tokens_input,
                SUM(COALESCE(tokens_output, 0)) as tokens_output, SUM(COALESCE(cost_usd, 0)) as cost_usd, AVG(duration_ms) as avg_ms')
            ->groupBy('model_used')->orderByDesc('requests')->get()
            ->map(fn ($r) => ['model' => $r->model_used, 'requests' => (int) $r->requests, 'tokens_input' => (int) $r->tokens_input,
                'tokens_output' => (int) $r->tokens_output, 'cost_usd' => round((float) $r->cost_usd, 6),
                'avg_duration_ms' => $r->avg_ms !== null ? (int) round($r->avg_ms) : null]);

        // Prompt and engine usage in the range, from the chat metadata written by T-017/T-018.
        $topPromptRows = $base()->where('tool_type', 'chat')
            ->whereNotNull(DB::raw("JSON_EXTRACT(metadata, '$.prompt_template_id')"))
            ->selectRaw("CAST(JSON_EXTRACT(metadata, '$.prompt_template_id') AS UNSIGNED) as template_id, COUNT(*) as uses")
            ->groupBy('template_id')->orderByDesc('uses')->limit(10)->get();
        $slugs = AiPromptTemplate::withTrashed()->whereIn('id', $topPromptRows->pluck('template_id'))->pluck('slug', 'id');
        $topPrompts = $topPromptRows->map(fn ($r) => ['id' => (int) $r->template_id, 'slug' => $slugs[$r->template_id] ?? null, 'uses' => (int) $r->uses]);

        $topEngines = $base()->where('tool_type', 'chat')
            ->whereNotNull(DB::raw("JSON_EXTRACT(metadata, '$.context.engine')"))
            ->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.context.engine')) as engine, COUNT(*) as uses")
            ->groupBy('engine')->orderByDesc('uses')->limit(10)->get()
            ->map(fn ($r) => ['engine' => $r->engine, 'uses' => (int) $r->uses]);

        return $this->ok([
            'from'   => $from->toDateString(),
            'to'     => $to->toDateString(),
            'totals' => [
                'requests'      => $requests,
                'completed'     => (int) $totals->completed,
                'failed'        => (int) $totals->failed,
                'error_rate'    => $requests ? round($totals->failed / $requests, 4) : 0,
                'users'         => (int) $totals->users,
                'tokens_input'  => (int) $totals->tokens_input,
                'tokens_output' => (int) $totals->tokens_output,
                'cost_usd'      => round((float) $totals->cost_usd, 6),
            ],
            'by_day'           => $byDay,
            'by_tool'          => $byTool,
            'by_model'         => $byModel,
            'top_prompts'      => $topPrompts,
            'top_engines'      => $topEngines,
            'prompt_usage_all' => AiPromptTemplate::orderByDesc('usage_count')->limit(10)->get(['id', 'slug', 'usage_count']),
        ]);
    }

    private function meta($page): array
    {
        return [
            'current_page' => $page->currentPage(),
            'last_page'    => $page->lastPage(),
            'per_page'     => $page->perPage(),
            'total'        => $page->total(),
        ];
    }
}
