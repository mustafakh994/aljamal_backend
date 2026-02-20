<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use SolutionForest\FilamentTree\Concern\ModelTree;

class Category extends Model
{
    use ModelTree;
    protected $fillable = [
        'slug',
        'name_ar',
        'name_en',
        'icon',
        'parent_id',
        'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
    }

    /** Root categories only (for main nav). */
    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id')->orderBy('sort_order');
    }

    /**
     * Get categories as flat options for Select with tree indentation (parent → children).
     * Used in admin product form to pick category or subcategory from a tree.
     */
    public static function getTreeOptionsForSelect(): array
    {
        $all = static::orderBy('sort_order')->get();
        $grouped = $all->groupBy('parent_id');
        $options = [];
        $append = function ($parentId, string $prefix = '') use ($grouped, &$append, &$options) {
            $children = $grouped->get($parentId, collect());
            foreach ($children as $cat) {
                $options[$cat->id] = $prefix . $cat->name_ar;
                $append($cat->id, $prefix . '  ');
            }
        };
        $append(null);

        return $options;
    }
}
