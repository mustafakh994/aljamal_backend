<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    /**
     * Main categories for nav (roots) + optional full tree for products filters.
     */
    public function index(): JsonResponse
    {
        $roots = Category::roots()->with('children')->get();

        $data = $roots->map(fn (Category $c) => [
            'id' => $c->slug,
            'name' => $c->name_ar,
            'nameEn' => $c->name_en,
            'icon' => $c->icon,
            'sort_order' => $c->sort_order,
            'children' => $c->children->map(fn (Category $child) => [
                'id' => $child->slug,
                'name' => $child->name_ar,
                'nameEn' => $child->name_en,
                'parent_slug' => $c->slug,
            ])->values()->all(),
        ])->values();

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Flat list of all categories (roots and children) for filters.
     */
    public function flat(): JsonResponse
    {
        $all = Category::orderBy('sort_order')->get();

        $data = $all->map(fn (Category $c) => [
            'id' => $c->slug,
            'name' => $c->name_ar,
            'nameEn' => $c->name_en,
            'icon' => $c->icon,
            'parent_id' => $c->parent_id ? Category::find($c->parent_id)?->slug : null,
        ])->values();

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }
}
