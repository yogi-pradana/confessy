<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Submit a Confession — Confesy</title>
  <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />
  @vite(['resources/css/app.css', 'resources/js/vue/main.js'])
</head>
<body class="bg-[#071540] min-h-screen text-white flex items-center justify-center">
  <!-- Mount point for Vue submit component -->
  <div id="vue-app" class="w-full max-w-lg p-6"></div>

  {{-- recipient data for Vue (hidden) --}}
  <div id="recipient-data" style="display:none" data-json='@json($recipient ?? null)'></div>

  <style>
    /* Dim the whole page by reducing brightness when a modal is open */
    .page-dim { filter: brightness(0.60); transition: filter 0.18s ease; }
    .modal-card { box-shadow: 0 12px 30px rgba(2,6,23,0.18); border: 1px solid rgba(2,6,23,0.06); }
  </style>
</body>
</html>
