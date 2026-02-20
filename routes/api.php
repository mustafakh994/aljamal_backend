<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\ImageProxyController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PushSubscriptionController;

// API للواجهة الأمامية و CopilotKit
Route::prefix('v1')->group(function () {
    // اتصل بنا - استقبال رسائل الزوار
    Route::post('/contacts', [ContactController::class, 'store']);

    // الفروع - للشات بوت والواجهة
    Route::get('/branches', [BranchController::class, 'index']);

    // التصنيفات والعلامات والمنتجات
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/flat', [CategoryController::class, 'flat']);
    Route::get('/brands', [BrandController::class, 'index']);
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/featured', [ProductController::class, 'featured']);
    Route::get('/products/{id}', [ProductController::class, 'show']);
    Route::get('/image-proxy', ImageProxyController::class)->name('api.image-proxy');

    // الشات بوت - لحفظ المحادثات (للاستخدام مع CopilotKit)
    Route::post('/chat/conversations', [ChatController::class, 'createConversation']);
    Route::post('/chat/conversations/{conversation}/messages', [ChatController::class, 'storeMessage']);
    Route::get('/chat/conversations/{conversation}/messages', [ChatController::class, 'getMessages']);

    // Web Push - اشتراك/إلغاء اشتراك
    Route::post('/push/subscribe', [PushSubscriptionController::class, 'subscribe']);
    Route::post('/push/unsubscribe', [PushSubscriptionController::class, 'unsubscribe']);
});
