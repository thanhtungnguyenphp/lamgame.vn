<?php

namespace App\Http\Controllers\Api\AiManage;

use App\Http\Controllers\Controller;
use App\Models\AiEngine;
use App\Models\AiPromptCategory;
use App\Models\AiPromptTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * T-019: manage the AI For Game prompt library and engines from the owner's management app.
 * Prefix /api/manage/ai, header X-Api-Key (api.key middleware).
 */
class AiManagePromptController extends Controller
{
    use RespondsForManage;

    private const SLUG = 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    // ================= Categories =================

    public function categoryIndex(): JsonResponse
    {
        $categories = AiPromptCategory::orderBy('sort_order')->orderBy('id')
            ->withCount(['templates as prompt_count'])
            ->get();

        return $this->ok($categories);
    }

    public function categoryStore(Request $request): JsonResponse
    {
        $data = $this->check($this->body($request), $this->categoryRules());
        $category = AiPromptCategory::create($data + ['sort_order' => 0, 'is_active' => true]);

        $this->audit($request, 'category.create', 'category:'.$category->id, $data);
        $this->flushLibrary();

        return $this->ok($category->fresh(), 201);
    }

    public function categoryUpdate(Request $request, int $id): JsonResponse
    {
        $category = AiPromptCategory::find($id);
        if (! $category) {
            return $this->fail('Không tìm thấy nhóm prompt.', 404);
        }

        $data = $this->check($this->body($request), $this->categoryRules($category->id, true));
        $category->update($data);

        $this->audit($request, 'category.update', 'category:'.$id, $data);
        $this->flushLibrary();

        return $this->ok($category->fresh());
    }

    public function categoryDestroy(Request $request, int $id): JsonResponse
    {
        $category = AiPromptCategory::find($id);
        if (! $category) {
            return $this->fail('Không tìm thấy nhóm prompt.', 404);
        }

        // Soft-deleted prompts still reference the category (foreign key), so count them too.
        $count = AiPromptTemplate::withTrashed()->where('category_id', $id)->count();
        if ($count > 0) {
            return $this->fail("Nhóm còn {$count} prompt (kể cả prompt đã xóa mềm). Chuyển hoặc xóa hẳn các prompt trước, hoặc tắt nhóm bằng is_active=false.", 409);
        }

        $category->delete();
        $this->audit($request, 'category.delete', 'category:'.$id);
        $this->flushLibrary();

        return $this->ok(['deleted' => true]);
    }

    private function categoryRules(?int $ignoreId = null, bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return [
            'slug'       => [$req, 'string', 'max:60', self::SLUG, Rule::unique('ai_prompt_categories', 'slug')->ignore($ignoreId)],
            'name'       => [$req, 'array'],
            'name.vi'    => ['required_with:name', 'string', 'max:80'],
            'name.en'    => ['nullable', 'string', 'max:80'],
            'name.de'    => ['nullable', 'string', 'max:80'],
            'icon'       => ['nullable', 'string', 'max:16'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'is_active'  => ['sometimes', 'boolean'],
        ];
    }

    // ================= Prompts =================

    public function promptIndex(Request $request): JsonResponse
    {
        $f = $this->check($request->query(), [
            'category_id' => ['nullable', 'integer'],
            'engine'      => ['nullable', 'string', 'max:40'],
            'is_active'   => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'q'           => ['nullable', 'string', 'max:100'],
            'trashed'     => ['nullable', 'in:with,only'],
            'sort'        => ['nullable', 'in:sort_order,usage_count,created_at,updated_at,id'],
            'dir'         => ['nullable', 'in:asc,desc'],
            'per_page'    => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = AiPromptTemplate::query()->with('category:id,slug,name');

        match ($f['trashed'] ?? null) {
            'with'  => $query->withTrashed(),
            'only'  => $query->onlyTrashed(),
            default => null,
        };

        if (isset($f['category_id'])) {
            $query->where('category_id', $f['category_id']);
        }
        if (isset($f['is_active'])) {
            $query->where('is_active', (bool) $f['is_active']);
        }
        if (isset($f['is_featured'])) {
            $query->where('is_featured', (bool) $f['is_featured']);
        }
        if (! empty($f['engine'])) {
            $query->where(fn ($q) => $q->whereNull('engines')->orWhereJsonLength('engines', 0)->orWhereJsonContains('engines', $f['engine']));
        }
        if (! empty($f['q'])) {
            $like = '%'.addcslashes($f['q'], '%_\\').'%';
            $query->where(fn ($q) => $q->where('slug', 'like', $like)->orWhere('title', 'like', $like)->orWhere('body', 'like', $like));
        }

        $sort = $f['sort'] ?? 'sort_order';
        $query->orderBy($sort, $f['dir'] ?? ($sort === 'sort_order' ? 'asc' : 'desc'))->orderBy('id');

        $page = $query->paginate((int) ($f['per_page'] ?? 20));

        return $this->ok($page->items(), 200, ['meta' => [
            'current_page' => $page->currentPage(),
            'last_page'    => $page->lastPage(),
            'per_page'     => $page->perPage(),
            'total'        => $page->total(),
        ]]);
    }

    public function promptShow(int $id): JsonResponse
    {
        $prompt = AiPromptTemplate::withTrashed()->with('category:id,slug,name')->find($id);

        return $prompt ? $this->ok($prompt) : $this->fail('Không tìm thấy prompt.', 404);
    }

    public function promptStore(Request $request): JsonResponse
    {
        $data = $this->check($this->body($request), $this->promptRules());
        $prompt = AiPromptTemplate::create($data + ['sort_order' => 0, 'is_active' => true, 'is_featured' => false]);

        $this->audit($request, 'prompt.create', 'prompt:'.$prompt->id, ['slug' => $prompt->slug]);
        $this->flushLibrary();

        return $this->ok($prompt->fresh('category'), 201);
    }

    public function promptUpdate(Request $request, int $id): JsonResponse
    {
        $prompt = AiPromptTemplate::withTrashed()->find($id);
        if (! $prompt) {
            return $this->fail('Không tìm thấy prompt.', 404);
        }

        $data = $this->check($this->body($request), $this->promptRules($prompt->id, true));
        $prompt->update($data);

        $this->audit($request, 'prompt.update', 'prompt:'.$id, array_keys($data));
        $this->flushLibrary();

        return $this->ok($prompt->fresh('category'));
    }

    public function promptStatus(Request $request, int $id): JsonResponse
    {
        $prompt = AiPromptTemplate::find($id);
        if (! $prompt) {
            return $this->fail('Không tìm thấy prompt.', 404);
        }

        $data = $this->check($this->body($request), [
            'is_active'   => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
        ]);
        if ($data === []) {
            return $this->fail('Cần is_active hoặc is_featured.', 422);
        }

        $prompt->update($data);
        $this->audit($request, 'prompt.status', 'prompt:'.$id, $data);
        $this->flushLibrary();

        return $this->ok($prompt->only(['id', 'slug', 'is_active', 'is_featured']));
    }

    public function promptReorder(Request $request): JsonResponse
    {
        $data = $this->check($this->body($request), [
            'items'              => ['required', 'array', 'min:1', 'max:500'],
            'items.*.id'         => ['required', 'integer', 'distinct', 'exists:ai_prompt_templates,id'],
            'items.*.sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data['items'] as $item) {
                AiPromptTemplate::withTrashed()->whereKey($item['id'])->update(['sort_order' => $item['sort_order']]);
            }
        });

        $this->audit($request, 'prompt.reorder', 'prompts', ['count' => count($data['items'])]);
        $this->flushLibrary();

        return $this->ok(['updated' => count($data['items'])]);
    }

    public function promptDestroy(Request $request, int $id): JsonResponse
    {
        $prompt = AiPromptTemplate::find($id);
        if (! $prompt) {
            return $this->fail('Không tìm thấy prompt.', 404);
        }

        $prompt->delete();
        $this->audit($request, 'prompt.delete', 'prompt:'.$id, ['slug' => $prompt->slug]);
        $this->flushLibrary();

        return $this->ok(['deleted' => true, 'restorable' => true]);
    }

    public function promptRestore(Request $request, int $id): JsonResponse
    {
        $prompt = AiPromptTemplate::onlyTrashed()->find($id);
        if (! $prompt) {
            return $this->fail('Không tìm thấy prompt đã xóa.', 404);
        }

        $prompt->restore();
        $this->audit($request, 'prompt.restore', 'prompt:'.$id);
        $this->flushLibrary();

        return $this->ok($prompt->fresh('category'));
    }

    public function export(): JsonResponse
    {
        $categories = AiPromptCategory::orderBy('sort_order')->get();
        $slugById = $categories->pluck('slug', 'id');

        return $this->ok([
            'version'     => 1,
            'exported_at' => now()->toIso8601String(),
            'engines'     => AiEngine::orderBy('sort_order')->get()->map->only(['slug', 'name', 'language', 'prompt_hint', 'sort_order', 'is_active']),
            'categories'  => $categories->map->only(['slug', 'name', 'icon', 'sort_order', 'is_active']),
            'prompts'     => AiPromptTemplate::orderBy('category_id')->orderBy('sort_order')->get()->map(fn ($p) => [
                'slug'        => $p->slug,
                'category'    => $slugById[$p->category_id] ?? null,
                'title'       => $p->title,
                'body'        => $p->body,
                'description' => $p->description,
                'engines'     => $p->engines,
                'is_featured' => $p->is_featured,
                'is_active'   => $p->is_active,
                'sort_order'  => $p->sort_order,
            ]),
        ]);
    }

    /**
     * Upsert prompts by slug. Body: {"prompts": [...same shape as export...], "dry_run": true|false}.
     * Categories are referenced by slug and must exist. dry_run validates and reports without writing.
     */
    public function import(Request $request): JsonResponse
    {
        $input = $this->body($request);
        $head = $this->check($input, [
            'prompts' => ['required', 'array', 'min:1', 'max:500'],
            'dry_run' => ['sometimes', 'boolean'],
        ]);
        $dryRun = (bool) ($head['dry_run'] ?? false);

        $categoryIds = AiPromptCategory::pluck('id', 'slug');
        $report = ['created' => [], 'updated' => [], 'errors' => []];

        DB::beginTransaction();
        try {
            foreach ($head['prompts'] as $i => $item) {
                $item = is_array($item) ? $item : [];
                $existing = isset($item['slug']) && is_string($item['slug'])
                    ? AiPromptTemplate::withTrashed()->where('slug', $item['slug'])->first()
                    : null;

                $item['category_id'] = $categoryIds[$item['category'] ?? ''] ?? ($item['category_id'] ?? null);
                unset($item['category']);

                $validator = \Illuminate\Support\Facades\Validator::make($item, $this->promptRules($existing?->id, (bool) $existing));
                if ($validator->fails()) {
                    $report['errors'][] = ['index' => $i, 'slug' => $item['slug'] ?? null, 'errors' => $validator->errors()->toArray()];
                    continue;
                }
                $data = $validator->validated();

                if ($existing) {
                    $existing->update($data);
                    $report['updated'][] = $existing->slug;
                } else {
                    AiPromptTemplate::create($data + ['sort_order' => 0, 'is_active' => true, 'is_featured' => false]);
                    $report['created'][] = $data['slug'];
                }
            }

            if ($dryRun) {
                DB::rollBack();
            } else {
                DB::commit();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        if (! $dryRun) {
            $this->audit($request, 'prompt.import', 'prompts', [
                'created' => count($report['created']),
                'updated' => count($report['updated']),
                'errors'  => count($report['errors']),
            ]);
            $this->flushLibrary();
        }

        return $this->ok($report + ['dry_run' => $dryRun]);
    }

    private function promptRules(?int $ignoreId = null, bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return [
            'category_id'   => [$req, 'integer', 'exists:ai_prompt_categories,id'],
            'slug'          => [$req, 'string', 'max:80', self::SLUG, Rule::unique('ai_prompt_templates', 'slug')->ignore($ignoreId)],
            'title'         => [$req, 'array'],
            'title.vi'      => ['required_with:title', 'string', 'max:150'],
            'title.en'      => ['nullable', 'string', 'max:150'],
            'title.de'      => ['nullable', 'string', 'max:150'],
            'body'          => [$req, 'array'],
            'body.vi'       => ['required_with:body', 'string', 'max:2000'],
            'body.en'       => ['nullable', 'string', 'max:2000'],
            'body.de'       => ['nullable', 'string', 'max:2000'],
            'description'   => ['sometimes', 'nullable', 'array'],
            'description.*' => ['nullable', 'string', 'max:300'],
            'engines'       => ['sometimes', 'nullable', 'array'],
            'engines.*'     => ['string', 'distinct', 'exists:ai_engines,slug'],
            'is_featured'   => ['sometimes', 'boolean'],
            'is_active'     => ['sometimes', 'boolean'],
            'sort_order'    => ['sometimes', 'integer', 'min:0', 'max:100000'],
        ];
    }

    // ================= Engines =================

    public function engineIndex(): JsonResponse
    {
        return $this->ok(AiEngine::orderBy('sort_order')->orderBy('id')->get());
    }

    public function engineStore(Request $request): JsonResponse
    {
        $data = $this->check($this->body($request), $this->engineRules());
        $engine = AiEngine::create($data + ['sort_order' => 0, 'is_active' => true]);

        $this->audit($request, 'engine.create', 'engine:'.$engine->id, $data);
        $this->flushLibrary();

        return $this->ok($engine->fresh(), 201);
    }

    public function engineUpdate(Request $request, int $id): JsonResponse
    {
        $engine = AiEngine::find($id);
        if (! $engine) {
            return $this->fail('Không tìm thấy engine.', 404);
        }

        $data = $this->check($this->body($request), $this->engineRules($engine->id, true));
        $engine->update($data);

        $this->audit($request, 'engine.update', 'engine:'.$id, $data);
        $this->flushLibrary();

        return $this->ok($engine->fresh());
    }

    public function engineDestroy(Request $request, int $id): JsonResponse
    {
        $engine = AiEngine::find($id);
        if (! $engine) {
            return $this->fail('Không tìm thấy engine.', 404);
        }

        $used = AiPromptTemplate::withTrashed()->whereJsonContains('engines', $engine->slug)->count();
        if ($used > 0) {
            return $this->fail("Engine đang được {$used} prompt dùng trong danh sách engines. Gỡ khỏi các prompt trước, hoặc tắt bằng is_active=false.", 409);
        }

        $engine->delete();
        $this->audit($request, 'engine.delete', 'engine:'.$id, ['slug' => $engine->slug]);
        $this->flushLibrary();

        return $this->ok(['deleted' => true]);
    }

    private function engineRules(?int $ignoreId = null, bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return [
            'slug'        => [$req, 'string', 'max:40', self::SLUG, Rule::unique('ai_engines', 'slug')->ignore($ignoreId)],
            'name'        => [$req, 'string', 'max:80'],
            'language'    => ['sometimes', 'nullable', 'string', 'max:80'],
            'prompt_hint' => ['sometimes', 'nullable', 'string', 'max:500'],
            'sort_order'  => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'is_active'   => ['sometimes', 'boolean'],
        ];
    }
}
