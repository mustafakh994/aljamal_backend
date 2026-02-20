<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // First, convert existing single image values to JSON arrays
        DB::table('products')->whereNotNull('image')->get()->each(function ($product) {
            $image = $product->image;
            if ($image && !str_starts_with($image, '[')) {
                // Convert single image to array
                DB::table('products')
                    ->where('id', $product->id)
                    ->update(['image' => json_encode([$image])]);
            }
        });

        Schema::table('products', function (Blueprint $table) {
            $table->json('image')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Convert JSON arrays back to single image (take first image)
        DB::table('products')->whereNotNull('image')->get()->each(function ($product) {
            $images = json_decode($product->image, true);
            if (is_array($images) && count($images) > 0) {
                DB::table('products')
                    ->where('id', $product->id)
                    ->update(['image' => $images[0]]);
            }
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('image')->nullable()->change();
        });
    }
};
