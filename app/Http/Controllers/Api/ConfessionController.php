<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Confession;
use App\Models\User;
use App\Notifications\ConfessionReceived;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class ConfessionController extends Controller
{
    public function store(Request $request, $id)
    {
    Log::info('Confession.store payload', $request->all());

        $request->validate([
            'message' => 'required',
            'email_pengirim' => 'nullable|email'
        ]);

        $recipient = User::findOrFail($id);

        $confession = Confession::create([
            'user_id' => $recipient->id,
            'message' => $request->message,
            'email_pengirim' => $request->email_pengirim,
        ]);

    Log::info('Confession created', ['id' => $confession->id, 'user_id' => $recipient->id]);

        try {
            $recipient->notify(new ConfessionReceived($confession));
        } catch (\Exception $e) {
            Log::error('Failed to send confession notification: ' . $e->getMessage());
        }

        return response()->json($confession, 201);
    }

    public function storePublic(Request $request)
    {
        $recipientId = $request->input('recipient_id');
        $recipientSlug = $request->input('recipient_slug');

        if (!$recipientId && !$recipientSlug) {
            return response()->json(['message' => 'recipient_id or recipient_slug required'], 422);
        }

        if ($recipientSlug && !$recipientId) {
            $user = User::where('share_slug', $recipientSlug)->first();
            if (!$user) return response()->json(['message' => 'Recipient not found'], 404);
            $recipientId = $user->id;
        }

        return $this->store($request, $recipientId);
    }

    // lihat semua confession milik user login
    public function index(Request $request)
    {
        $user = $request->user();

        return response()->json(Confession::with('replies')->where('user_id', $user->id)->get());
    }

  
    public function show($id)
    {
        return response()->json(Confession::with('replies')->findOrFail($id));
    }


    public function destroy($id, Request $request)
    {
        $confession = Confession::findOrFail($id);
        $authId = Auth::id();
        if (!$authId || $confession->user_id !== $authId) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $confession->delete();

        return response()->json(['message' => 'Confession deleted']);
    }
}
