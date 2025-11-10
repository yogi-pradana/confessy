<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>{{ config('app.name', 'Confesy') }}</title>
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />
  @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/vue/main.js'])
</head>
<body class="bg-white text-[#0b1220] font-sans">
  <div id="app" class="min-h-screen bg-[#07203b] text-white">
    <nav class="max-w-5xl mx-auto px-6 py-4 flex items-center justify-between">
      <div class="text-xl font-semibold">Confesy</div>
      <div>
        <span id="navUserName" class="text-xl font-semibold">@auth{{ auth()->user()->name }}@endauth</span>
      </div>
    </nav>

    <main class="max-w-5xl mx-auto p-6">
      @yield('content')
    </main>
  </div>
</body>
</html>
