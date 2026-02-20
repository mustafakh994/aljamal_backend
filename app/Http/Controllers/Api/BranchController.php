<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Http\JsonResponse;

class BranchController extends Controller
{
    /**
     * قائمة الفروع - للواجهة والشات بوت (CopilotKit tools)
     */
    public function index(): JsonResponse
    {
        $branches = Branch::orderBy('sort_order')->get();

        return response()->json([
            'success' => true,
            'data' => $branches,
        ]);
    }
}
