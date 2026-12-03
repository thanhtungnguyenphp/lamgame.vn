<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Engine/library a user can pick in AI For Game (T-018). Chat requests only accept active slugs.
 */
class AiEngine extends Model
{
    protected $fillable = ['slug', 'name', 'language', 'prompt_hint', 'sort_order', 'is_active'];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
