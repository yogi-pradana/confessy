<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

Route::get('/', function () {
    return view('welcome');
});

// Show landing

// When user visits /login or /register, show the dashboard blade (SPA behavior)
Route::get('/login', function () {
    return view('dashboard');
})->name('login');

Route::get('/register', function () {
    return view('dashboard');
})->name('register');

// Protected dashboard (Sanctum)
use App\Models\Confession;

Route::middleware(['auth:sanctum'])->get('/dashboard', function () {
    // provide initial confessions to the view so the Vue dashboard can render immediately
    $initialConfessions = Confession::with('replies')->where('user_id', Auth::id())->get();
    return view('dashboard', ['initialConfessions' => $initialConfessions]);
})->name('dashboard');

// Logout route (web) - revoke token if provided, otherwise logout session
Route::get('/logout', function (\Illuminate\Http\Request $request) {
    $user = $request->user();

    // If Authorization: Bearer <token> sent, delete that token
    $authHeader = $request->header('Authorization');
    if ($authHeader && str_starts_with($authHeader, 'Bearer ')) {
        $token = substr($authHeader, 7);
        if ($user) {
            // delete token matching the plain text (if you store hashed tokens)
            $user->tokens()->where('token', hash('sha256', $token))->delete();
        }
    } else {
        // fallback: session logout
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    return redirect('/');
})->name('logout');

// Public submit page for anonymous confessions
Route::get('/submit', function () {
    return view('submit');
})->name('submit');

// Public share link: /r/{slug} -> shows submit page for specific user
Route::get('/r/{slug}', function ($slug) {
    $user = \App\Models\User::where('share_slug', $slug)->firstOrFail();
    return view('submit', ['recipient' => ['id' => $user->id, 'name' => $user->name, 'slug' => $slug]]);
})->name('share.submit');

// Web-based login helper (for creating session cookie from JS)
Route::post('/login-web', function (\Illuminate\Http\Request $request) {
    $credentials = $request->only('email', 'password');
    if (\Illuminate\Support\Facades\Auth::attempt($credentials)) {
        $request->session()->regenerate();
        return response()->json(['ok' => true]);
    }
    return response()->json(['ok' => false], 401);
});
