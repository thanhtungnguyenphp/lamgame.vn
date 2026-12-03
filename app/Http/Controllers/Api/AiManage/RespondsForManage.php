<?php

namespace App\Http\Controllers\Api\AiManage;

use App\Services\AI\AiPromptLibrary;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * T-019: shared helpers for /api/manage/ai. Same response shape as the other manage APIs:
 * {"success": true, "data": ...} and {"success": false, "message": ..., "errors": {...}}.
 */
trait RespondsForManage
{
    protected function ok(mixed $data = null, int $status = 200, array $extra = []): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data] + $extra, $status);
    }

    protected function fail(string $message, int $status, array $errors = []): JsonResponse
    {
        return response()->json(array_filter([
            'success' => false,
            'message' => $message,
            'errors'  => $errors ?: null,
        ], fn ($v) => $v !== null), $status);
    }

    /**
     * Validate and return only the validated keys; 422 in the manage response shape.
     */
    protected function check(array $input, array $rules): array
    {
        $validator = Validator::make($input, $rules);

        if ($validator->fails()) {
            throw new HttpResponseException($this->fail('Dữ liệu không hợp lệ.', 422, $validator->errors()->toArray()));
        }

        return $validator->validated();
    }

    /**
     * Audit log for every write (no API key in the log).
     */
    protected function audit(Request $request, string $action, string $target, array $changes = []): void
    {
        $admin = $request->input('auth_admin');

        Log::channel('ai_manage')->info('ai.manage', [
            'admin_id' => $admin?->id,
            'action'   => $action,
            'target'   => $target,
            'changes'  => $changes,
            'ip'       => $request->ip(),
        ]);
    }

    protected function flushLibrary(): void
    {
        app(AiPromptLibrary::class)->flush();
    }

    /**
     * Request input without the admin model that ApiKeyAuth merges into it.
     */
    protected function body(Request $request): array
    {
        return $request->except('auth_admin');
    }
}
