<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminChatThreadTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_inbox_keeps_conversation_after_its_messages_are_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->post(route('messages.store'), ['message' => 'Please contact me about my booking.'])
            ->assertRedirect(route('messages.index'));

        $this->assertDatabaseHas('chat_threads', ['customer_id' => $customer->id]);
        DB::table('chat_messages')->where('customer_id', $customer->id)->delete();

        $this->actingAs($admin)
            ->get(route('admin.messages.index'))
            ->assertOk()
            ->assertSee($customer->email)
            ->assertSee('No messages yet.');
    }
}
