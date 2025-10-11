<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Confession;
use App\Models\Reply;
use Illuminate\Support\Facades\Mail;
use App\Mail\ReplyToSenderMail;
use Illuminate\Support\Facades\Log;

class ReplyController extends Controller
{
    // list replies for a confession
    public function index($confessionId)
    {
        $confession = Confession::with('replies')->findOrFail($confessionId);

        return response()->json($confession->replies);
    }

    // store a reply (user)
    public function store(Request $request, $id)
    {
        $request->validate(['reply' => 'required']);

        $confession = Confession::findOrFail($id);

        $reply = Reply::create([
            'confession_id' => $confession->id,
            'reply' => $request->reply,
        ]);

        $confession->update(['status' => 'replied']);

        // jika pengirim meninggalkan email, kirim balasan ke email tersebut
        if ($confession->email_pengirim) {
            try {
                // send immediately so tests using Mail::fake()->assertSent work
                Mail::to($confession->email_pengirim)->send(new ReplyToSenderMail($reply, $confession));
            } catch (\Exception $e) {
                Log::error('Failed to send reply email to sender: ' . $e->getMessage());
            }
        }

        return response()->json($reply, 201);
    }

    // delete a reply
    public function destroy($id)
    {
        $reply = Reply::findOrFail($id);
        $reply->delete();

        return response()->json(['message' => 'Reply deleted']);
    }
}