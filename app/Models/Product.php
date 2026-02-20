<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    protected $fillable = [
        'id',
        'category_id',
        'brand_id',
        'name_ar',
        'name_en',
        'description',
        'price',
        'old_price',
        'image',
        'badge',
        'rating',
        'reviews',
        'in_stock',
        'features',
        'machine_type',
        'machine_sub_type',
        'video_url',
        'video_path',
        'brochure_path',
        'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'old_price' => 'decimal:2',
        'rating' => 'decimal:2',
        'reviews' => 'integer',
        'in_stock' => 'boolean',
        'features' => 'array',
        'image' => 'array',
        'sort_order' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }
}
