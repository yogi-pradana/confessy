<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Submit a Confession — Confesy</title>
  <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />
  @vite(['resources/css/app.css'])
</head>
<body class="bg-[#071540] min-h-screen text-white flex items-center justify-center">
  <div class="w-full max-w-lg p-6 bg-white rounded text-[#07203b]">
    <h1 class="text-2xl font-semibold mb-4">Kirim Confession Anonim</h1>
    @if(!empty($recipient))
      <p class="text-sm text-gray-600 mb-2">Mengirim untuk: <strong>{{ $recipient['name'] }}</strong></p>
    @endif
    <p class="text-sm text-gray-600 mb-4">Tulis curahan hati Anda. Pesan akan dikirim sebagai anonim.</p>

    <form id="submitForm" class="space-y-4">
      <div>
        <label class="block text-sm text-[#07203b]">Confession</label>
        <textarea name="message" required rows="5" class="w-full border rounded px-3 py-2 text-[#07203b] placeholder-gray-500 bg-white"></textarea>
      </div>
      <div>
        <label class="block text-sm text-[#07203b]">Email (opsional)</label>
        <input name="email_pengirim" type="email" placeholder="contoh@domain.com" class="w-full border rounded px-3 py-2 text-[#07203b] placeholder-gray-500 bg-white" autocomplete="email" />
        <p class="text-xs text-gray-500 mt-1">Masukkan email jika Anda ingin menerima balasan. Email bersifat opsional dan hanya digunakan untuk mengirim balasan.</p>
      </div>
      <div class="flex justify-end gap-2">
        <a href="/" class="px-4 py-2 border rounded">Back</a>
  <button id="sendBtn" type="button" onclick="window.handleSubmitEvent && window.handleSubmitEvent(event)" style="position:relative;z-index:10;" class="px-4 py-2 bg-[#07203b] text-white rounded">Send</button>
      </div>
    </form>

    <div id="feedback" class="mt-4 text-sm"></div>
    <div id="debugPanel" class="mt-4 text-xs text-gray-600 bg-gray-100 p-3 rounded break-words" style="display:none;">
      <div><strong>Debug</strong></div>
      <div class="mt-2"><strong>Endpoint:</strong> <span id="dbg-endpoint"></span></div>
      <div class="mt-1"><strong>Payload:</strong>
        <pre id="dbg-payload" class="whitespace-pre-wrap text-[12px] bg-white p-2 rounded border mt-1"></pre>
      </div>
      <div class="mt-1"><strong>Response Status:</strong> <span id="dbg-status"></span></div>
      <div class="mt-1"><strong>Response Body:</strong>
        <pre id="dbg-body" class="whitespace-pre-wrap text-[12px] bg-white p-2 rounded border mt-1"></pre>
      </div>
    </div>
  </div>

  <style>
    /* Dim the whole page by reducing brightness when a modal is open */
  .page-dim { filter: brightness(0.60); transition: filter 0.18s ease; }
  .modal-card { box-shadow: 0 12px 30px rgba(2,6,23,0.18); border: 1px solid rgba(2,6,23,0.06); }
  </style>

  <!-- Success modal -->
  <div id="successModal" class="fixed inset-0 flex items-center justify-center bg-transparent hidden">
    <div class="bg-white rounded-lg p-6 w-full max-w-md text-[#07203b] modal-card">
      <div class="flex justify-between items-start">
        <h3 class="text-lg font-semibold">Terima kasih!</h3>
      </div>
      <p class="mt-4">Confession berhasil terkirim.</p>
    </div>
  </div>

  {{-- recipient data for JS (avoid inline Blade JSON inside script) --}}
  {{-- Use single-quoted JSON to avoid HTML entity encoding issues when parsing in JS --}}
  <div id="recipient-data" style="display:none" data-json='@json($recipient ?? null)'></div>

  <script>
    (function(){
      // Derive a robust api root. If dashboard provided laravel-data it contains
      // apiBase which may be absolute or relative. Fall back to window.location.
      // Determine API base. Prefer laravel-data.apiBase when present, else use origin + '/api'.
      const laravelData = document.getElementById('laravel-data')?.dataset?.json;
      let apiBase = '/api';
      try {
        if (laravelData) {
          const parsed = JSON.parse(laravelData);
          if (parsed.apiBase) apiBase = parsed.apiBase;
        }
      } catch (e) {
        console.debug('Invalid laravel-data JSON', e);
      }

      // Normalize to an absolute base URL (include origin)
      const origin = window.location.origin;
      const base = apiBase.startsWith('http') ? apiBase.replace(/\/$/, '') : (origin + (apiBase.startsWith('/') ? apiBase : ('/' + apiBase))).replace(/\/$/, '');

      const recipientEl = document.getElementById('recipient-data');
      let recipient = null;
      if (recipientEl && recipientEl.dataset && typeof recipientEl.dataset.json === 'string' && recipientEl.dataset.json.length) {
        try {
          recipient = JSON.parse(recipientEl.dataset.json);
        } catch (e) {
          console.warn('Failed to parse recipient-data JSON, falling back to null', e, recipientEl.dataset.json);
          recipient = null;
        }
      }
      const form = document.getElementById('submitForm');
      const feedback = document.getElementById('feedback');
      const sendBtn = document.getElementById('sendBtn');

      // named handler so we can attach to both submit event and button click
      async function handleSubmitEvent(e) {
        // prevent double submission: if already sending, ignore subsequent calls
        if (handleSubmitEvent._running) {
          console.debug('Submission ignored because a send is in progress');
          if (e && typeof e.preventDefault === 'function') e.preventDefault();
          return;
        }
        handleSubmitEvent._running = true;

        if (e && typeof e.preventDefault === 'function') e.preventDefault();
        feedback.textContent = 'Sending...';
        // disable send button to give visual feedback and avoid duplicate clicks
        try { if (sendBtn) sendBtn.setAttribute('disabled', 'disabled'); } catch (err) {}
        const data = Object.fromEntries(new FormData(form));

        // If recipient id not injected server-side, attempt to parse slug from URL
        // (support /r/{slug} share link). We'll POST to public /api/confessions
        // with recipient_slug in the body when only slug is available.
        let endpoint;
        let payload = data;
        if (recipient && recipient.id) {
          endpoint = base + '/users/' + encodeURIComponent(recipient.id) + '/confessions';
        } else {
          // try to parse slug from path: /r/{slug}
          const m = window.location.pathname.match(/\/r\/([^\/]+)/);
          if (!m) {
            feedback.textContent = 'Recipient not found. Use the share link to send a confession.';
            console.warn('Submit attempted without recipient or slug', { recipient, data });
            return;
          }
          const slug = decodeURIComponent(m[1]);
          endpoint = base + '/confessions';
          payload = Object.assign({}, data, { recipient_slug: slug });
        }

        try {
          console.debug('Submitting confession to', endpoint, payload);
          const res = await fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(payload)
          });

          // Read response body and attempt JSON parse
          const text = await res.text();
          let body = null;
          try { body = JSON.parse(text); } catch (e) { body = text; }

          // Show debug panel with endpoint/payload/response only when debug mode enabled
          try {
            if (window.location.search && window.location.search.indexOf('debug=1') !== -1) {
              document.getElementById('debugPanel').style.display = 'block';
            }
          } catch (e) { /* ignore */ }
          document.getElementById('dbg-endpoint').textContent = endpoint;
          document.getElementById('dbg-payload').textContent = JSON.stringify(payload, null, 2);
          document.getElementById('dbg-status').textContent = res.status;
          document.getElementById('dbg-body').textContent = (typeof body === 'string') ? body : JSON.stringify(body, null, 2);

          if (res.ok) {
            feedback.textContent = 'Confession sent — thank you!';
            if (body && body.id) feedback.textContent += ' (id: ' + body.id + ')';
            form.reset();
            console.debug('Confession response', res.status, body, { endpoint, payload });

            // show success modal
            const modal = document.getElementById('successModal');
            const closeBtn = document.getElementById('successClose');
            const okBtn = document.getElementById('successOk');
            if (modal) {
              modal.classList.remove('hidden');
              // dim the page (instead of using a dark overlay)
              try { document.body.classList.add('page-dim'); } catch (e) {}
              // attach close handlers
              function hideModal() { modal.classList.add('hidden'); try { document.body.classList.remove('page-dim'); } catch (e) {} }
              if (closeBtn) closeBtn.addEventListener('click', hideModal);
              if (okBtn) okBtn.addEventListener('click', hideModal);
              // auto-hide after ~2 seconds (no OK press required)
              setTimeout(hideModal, 2000);
            }
          } else {
            console.error('Confession failed', res.status, body, { endpoint, payload });
            // Give more helpful feedback: show server message if present and include status
            if (body && body.message) {
              feedback.textContent = body.message + ' (status ' + res.status + ')';
            } else if (typeof body === 'string' && body.length) {
              feedback.textContent = body + ' (status ' + res.status + ')';
            } else {
              feedback.textContent = 'Failed to send confession (status ' + res.status + ')';
            }
          }
        } catch (err) {
          console.error(err);
          feedback.textContent = 'Network error';
        } finally {
          // re-enable sending
          handleSubmitEvent._running = false;
          try { if (sendBtn) sendBtn.removeAttribute('disabled'); } catch (err) {}
        }
      }

      // expose handler so inline onclick also works if addEventListener fails
      try { window.handleSubmitEvent = handleSubmitEvent; } catch (e) { /* ignore */ }

      // attach handlers
      try {
        form.addEventListener('submit', handleSubmitEvent);
      } catch (err) {
        console.debug('Failed to attach form submit handler', err);
      }
      try {
        if (sendBtn) sendBtn.addEventListener('click', handleSubmitEvent);
      } catch (err) {
        console.debug('Failed to attach button click handler', err);
      }
    })();
  </script>
</body>
</html>
