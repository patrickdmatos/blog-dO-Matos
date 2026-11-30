<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Post extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'description',
        'published_at',
        'draft',
        'toc',
        'cover_path',
        'cover_alt',
        'body',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'draft' => 'boolean',
            'toc' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * Posts que o site público pode mostrar.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('draft', false)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }
}
