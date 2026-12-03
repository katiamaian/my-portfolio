<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class CustomerChatController extends Controller
{
    public function markRead(Request $request): Response
    {
        abort_if($request->user()->isAdmin(), 404);

        DB::table('chat_messages')
            ->where('customer_id', $request->user()->id)
            ->where('sender_role', 'admin')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->noContent();
    }

    public function index(Request $request): View
    {
        abort_if($request->user()->isAdmin(), 404);

        DB::table('chat_messages')
            ->where('customer_id', $request->user()->id)
            ->where('sender_role', 'admin')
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

        DB::transaction(function () use ($request, $message, $createdAt): void {
            DB::table('chat_threads')->insertOrIgnore([
                'customer_id' => $request->user()->id,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
            DB::table('chat_threads')
                ->where('customer_id', $request->user()->id)
                ->update(['updated_at' => $createdAt]);

            DB::table('chat_messages')->insert([
                'customer_id' => $request->user()->id,
                'sender_id' => $request->user()->id,
                'sender_role' => 'customer',
                'message' => $message,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'created_at' => $createdAt->format('M j, g:i A'),
            ], 201);
        }

        return redirect()
            ->route('messages.index')
            ->with('status', 'Message sent to the resort team.');
    }
}
