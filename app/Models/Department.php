<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'parent_id',
        'manager_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id')->withTrashed();
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id')->withTrashed();
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Collect this department ID and all nested descendant department IDs.
     *
     * @return array<int, int>
     */
    public function descendantIds(): array
    {
        $ids = [$this->id];
        $children = self::query()->where('parent_id', $this->id)->get(['id']);

        foreach ($children as $child) {
            $ids = array_merge($ids, $child->descendantIds());
        }

        return array_values(array_unique($ids));
    }

    /**
     * Traverse upward to return the top-level sector department.
     */
    public function rootSector(): self
    {
        $current = $this;
        $visited = [];

        while ($current->parent_id !== null && ! in_array($current->parent_id, $visited, true)) {
            $visited[] = $current->id;
            $parent = $current->parent;
            if (! $parent) {
                break;
            }
            $current = $parent;
        }

        return $current;
    }

    public function getFullPathAttribute(): string
    {
        $names = [$this->name];
        $current = $this;
        $visited = [$this->id];

        while ($current->parent_id !== null && ! in_array($current->parent_id, $visited, true)) {
            $parent = $current->parent;
            if (! $parent) {
                break;
            }
            $visited[] = $parent->id;
            array_unshift($names, $parent->name);
            $current = $parent;
        }

        return implode(' / ', $names);
    }
}
