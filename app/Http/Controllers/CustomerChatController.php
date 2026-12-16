<?php

namespace App\Http\Controllers;

use App\Support\BookingMonitoring;
use App\Support\ResortChatbot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class CustomerChatController extends Controller
{
    public function askGuest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $message = trim($validated['message']);
        $now = now();
        $displayNow = $now->copy()->setTimezone(BookingMonitoring::DISPLAY_TIMEZONE);
        $reply = ResortChatbot::reply($message, $request->user());

        return response()->json([
            'message' => $message,
            'created_at' => $displayNow->format('M j, g:i A'),
            'reply' => [
                'sender_label' => "Mitchell's Park Assistant (24/7)",
                'message' => $reply,
                'created_at' => $displayNow->format('M j, g:i A'),
            ],
        ]);
    }

    public function markRead(Request $request): Response
    {
        abort_if($request->user()->isAdmin(), 404);

        DB::table('chat_messages')
            ->where('customer_id', $request->user()->id)
            ->whereIn('sender_role', ['admin', 'bot'])
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->noContent();
    }

    public function index(Request $request): View
    {
        abort_if($request->user()->isAdmin(), 404);

        DB::table('chat_messages')
            ->where('customer_id', $request->user()->id)
            ->whereIn('sender_role', ['admin', 'bot'])
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return view('messages.customer', [
            'messages' => DB::table('chat_messages')
                ->where('customer_id', $request->user()->id)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function store(Request $request): SymfonyResponse
    {
        abort_if($request->user()->isAdmin(), 404);
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:5000'],
        ]);
        $message = trim($validated['message']);
        $createdAt = now();
        $botReply = ResortChatbot::reply($message, $request->user());
        $replyAt = $createdAt->copy()->addSecond();
        $expectsJson = $request->expectsJson();

        DB::transaction(function () use ($request, $message, $createdAt, $botReply, $replyAt, $expectsJson): void {
            DB::table('chat_threads')->insertOrIgnore([
                'customer_id' => $request->user()->id,
                'created_at' => $createdAt,
                'updated_at' => $replyAt,
            ]);
            DB::table('chat_threads')
                ->where('customer_id', $request->user()->id)
                ->update(['updated_at' => $replyAt]);

            DB::table('chat_messages')->insert([
                [
                    'customer_id' => $request->user()->id,
                    'sender_id' => $request->user()->id,
                    'sender_role' => 'customer',
                    'message' => $message,
                    'read_at' => null,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ],
                [
                    'customer_id' => $request->user()->id,
                    'sender_id' => null,
                    'sender_role' => 'bot',
                    'message' => $botReply,
                    'read_at' => $expectsJson ? $replyAt : null,
                    'created_at' => $replyAt,
                    'updated_at' => $replyAt,
                ],
            ]);
        });

        if ($expectsJson) {
            $tz = BookingMonitoring::DISPLAY_TIMEZONE;

            return response()->json([
                'message' => $message,
                'created_at' => $createdAt->copy()->setTimezone($tz)->format('M j, g:i A'),
                'reply' => [
                    'sender_label' => "Mitchell's Park Assistant (24/7)",
                    'message' => $botReply,
                    'created_at' => $replyAt->copy()->setTimezone($tz)->format('M j, g:i A'),
                ],
            ], 201);
        }

        return redirect()
            ->route('messages.index')
            ->with('status', 'Message sent and answered by our 24/7 Assistant.');
    }
}
