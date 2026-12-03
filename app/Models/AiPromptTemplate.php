<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedJson;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Suggested prompt in the AI For Game library (T-018).
 * body may contain {engine} (replaced with the selected engine) and [placeholders] the user fills in.
 */
class AiPromptTemplate extends Model
{
    use HasLocalizedJson;
    use SoftDeletes;

    protected $fillable = [
        'category_id', 'slug', 'title', 'body', 'description', 'engines',
        'is_featured', 'sort_order', 'is_active', 'usage_count',
    ];

    protected $casts = [
        'title'       => 'array',
        'body'        => 'array',
        'description' => 'array',
        'engines'     => 'array',
        'is_featured' => 'boolean',
        'is_active'   => 'boolean',
        'sort_order'  => 'integer',
        'usage_count' => 'integer',
    ];

    public function category()
    {
        return $this->belongsTo(AiPromptCategory::class, 'category_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
