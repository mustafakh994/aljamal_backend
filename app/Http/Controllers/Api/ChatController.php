<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    /**
     * إنشاء محادثة جديدة - للزوار (CopilotKit)
     */
    public function createConversation(Request $request): JsonResponse
    {
        $sessionId = $request->input('session_id', Str::uuid()->toString());

        $conversation = ChatConversation::updateOrCreate(
            ['session_id' => $sessionId],
            [
                'visitor_id' => $request->input('visitor_id'),
                'metadata' => $request->input('metadata', []),
                'last_activity_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $conversation->id,
                'session_id' => $conversation->session_id,
            ],
        ], 201);
    }

    /**
     * حفظ رسالة في المحادثة
     */
    public function storeMessage(Request $request, ChatConversation $conversation): JsonResponse
    {
        $validated = $request->validate([
            'role' => 'required|in:user,assistant,system',
            'content' => 'required|string',
            'metadata' => 'nullable|array',
        ]);

        $message = $conversation->messages()->create($validated);
        $conversation->update(['last_activity_at' => now()]);

        return response()->json([
            'success' => true,
            'data' => $message,
        ], 201);
    }

    /**
     * جلب رسائل المحادثة
     */
    public function getMessages(ChatConversation $conversation): JsonResponse
    {
        $messages = $conversation->messages()->orderBy('created_at')->get();

        return response()->json([
            'success' => true,
            'data' => $messages,
        ]);
    }
}
