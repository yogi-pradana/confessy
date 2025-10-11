<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use App\Mail\ReplyToSenderMail;
use App\Models\User;

class ReplyEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_reply_sends_email_to_sender_when_email_provided()
    {
        Mail::fake();

        $recipient = User::factory()->create();

        // create confession via API
        $response = $this->postJson("/api/users/{$recipient->id}/confessions", [
            'message' => 'Hello',
            'email_pengirim' => 'anon@example.test'
        ]);
        $response->assertStatus(201);
        $confessionId = $response->json('id');

        // reply as recipient
        $this->actingAs($recipient, 'sanctum')
            ->postJson("/api/confessions/{$confessionId}/reply", ['reply' => 'Thanks'])
            ->assertStatus(201);

        Mail::assertSent(ReplyToSenderMail::class, function ($mail) {
            return $mail->hasTo('anon@example.test');
        });
    }
}
