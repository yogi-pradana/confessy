<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\Confession;
use Illuminate\Support\Facades\Notification;
use App\Notifications\ConfessionReceived;

class ConfessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_sender_cannot_delete_confession_but_recipient_can()
    {
        Notification::fake();

        // buat recipient dan sender
        $recipient = User::factory()->create();
        $sender = User::factory()->create();

        // sender kirim confession ke recipient (public endpoint)
        $response = $this->postJson("/api/users/{$recipient->id}/confessions", [
            'message' => 'Hello anonymous',
            'email_pengirim' => 'anon@example.com'
        ]);

        $response->assertStatus(201);

        $confessionId = $response->json('id');

        // notifikasi harus terkirim
        Notification::assertSentTo($recipient, ConfessionReceived::class);

        // sender mencoba menghapus -> harus 403
        $this->actingAs($sender, 'sanctum')
            ->deleteJson("/api/confessions/{$confessionId}")
            ->assertStatus(403);

        // recipient login dan hapus -> berhasil
        $this->actingAs($recipient, 'sanctum')
            ->deleteJson("/api/confessions/{$confessionId}")
            ->assertStatus(200)
            ->assertJson(['message' => 'Confession deleted']);
    }
}
