<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedJson;
use Illuminate\Database\Eloquent\Model;

class AiPromptCategory extends Model
{
    use HasLocalizedJson;

    protected $fillable = ['slug', 'name', 'icon', 'sort_order', 'is_active'];

    protected $casts = [
        'name'       => 'array',
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    public function templates()
    {
        return $this->hasMany(AiPromptTemplate::class, 'category_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
