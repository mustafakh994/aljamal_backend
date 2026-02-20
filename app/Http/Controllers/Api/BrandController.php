<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;

class BrandController extends Controller
{
    public function index(): JsonResponse
    {
        $brands = Brand::orderBy('sort_order')->orderBy('name')->pluck('name');

        return response()->json([
            'success' => true,
            'data' => $brands->values()->all(),
        ]);
    }
}
