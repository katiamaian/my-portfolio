<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminChatController extends Controller
{
    public function index(): View
    {
        $threads = DB::table('chat_threads')
            ->join('users', 'chat_threads.customer_id', '=', 'users.id')
            ->leftJoin('chat_messages', 'chat_messages.customer_id', '=', 'chat_threads.customer_id')
            ->select(
                'chat_threads.customer_id',
                'users.name as customer_name',
                'users.email as customer_email',
                'users.profile_photo_path as customer_photo',
                DB::raw('COALESCE(MAX(chat_messages.created_at), chat_threads.updated_at) AS last_activity'),
                DB::raw("COALESCE(SUM(CASE WHEN chat_messages.sender_role = 'customer' AND chat_messages.read_at IS NULL THEN 1 ELSE 0 END), 0) AS unread_count"),
                DB::raw('(SELECT latest.message FROM chat_messages AS latest WHERE latest.customer_id = chat_threads.customer_id ORDER BY latest.id DESC LIMIT 1) AS last_message')
            )
            ->groupBy('chat_threads.customer_id', 'chat_threads.updated_at', 'users.name', 'users.email', 'users.profile_photo_path')
            ->orderByDesc('last_activity')
            ->get();

        return view('admin.messages.index', ['threads' => $threads]);
    }

    public function show(int $customer): View
    {
        $customerRecord = DB::table('users')
            ->where('id', $customer)
            ->where('role', 'customer')
            ->first();
        abort_if($customerRecord === null, 404);

        DB::table('chat_messages')
            ->where('customer_id', $customer)
            ->where('sender_role', 'customer')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return view('admin.messages.show', [
            'customer' => $customerRecord,
            'messages' => DB::table('chat_messages')
                ->where('customer_id', $customer)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function store(Request $request, int $customer): RedirectResponse
    {
        $customerRecord = DB::table('users')
            ->where('id', $customer)
            ->where('role', 'customer')
            ->first();
        abort_if($customerRecord === null, 404);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $createdAt = now();

        DB::transaction(function () use ($customerRecord, $request, $validated, $createdAt): void {
            DB::table('chat_threads')->insertOrIgnore([
                'customer_id' => $customerRecord->id,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
            DB::table('chat_threads')
                ->where('customer_id', $customerRecord->id)
                ->update(['updated_at' => $createdAt]);

            DB::table('chat_messages')->insert([
                'customer_id' => $customerRecord->id,
                'sender_id' => $request->user()->id,
                'sender_role' => 'admin',
                'message' => trim($validated['message']),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        });

        return redirect()
            ->route('admin.messages.show', ['customer' => $customerRecord->id])
            ->with('status', 'Reply saved to the customer message thread.');
    }
}
