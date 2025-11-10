@extends('layouts.app')

@section('content')
  <div id="vue-app"></div>

  <!-- Reply modal -->
  <div id="reply-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center">
    <div class="bg-white text-[#07203b] rounded p-6 w-full max-w-lg modal-card">
      <h4 class="font-semibold mb-2">Reply</h4>
      <p id="reply-confession-text" class="text-sm mb-3"></p>
      <textarea id="reply-input" class="w-full border rounded p-2 mb-3" rows="4"></textarea>
      <div class="flex justify-end gap-2">
        <button id="reply-cancel" class="px-3 py-1 border rounded">Cancel</button>
        <button id="reply-send" class="px-3 py-1 bg-[#06263a] text-white rounded">Send</button>
      </div>
    </div>
  </div>

  <style>
    /* Dim the whole page by reducing brightness when a modal is open */
  .page-dim { filter: brightness(0.60); transition: filter 0.18s ease; }
  /* Modal card shading to make popups stand out */
  .modal-card { box-shadow: 0 12px 30px rgba(2,6,23,0.18); border: 1px solid rgba(2,6,23,0.06); }
  </style>

  <!-- Reply success modal (shown after sending a reply) -->
  <div id="replySuccessModal" class="fixed inset-0 flex items-center justify-center bg-transparent hidden">
    <div class="bg-white rounded-lg p-6 w-full max-w-md text-[#07203b] modal-card">
      <div class="flex justify-between items-start">
        <h3 class="text-lg font-semibold">Berhasil</h3>
      </div>
      <p class="mt-4">Balasan berhasil dikirim.</p>
    </div>
  </div>

  <!-- Delete success modal (shown after deleting a confession or bulk delete) -->
  <div id="deleteSuccessModal" class="fixed inset-0 flex items-center justify-center bg-transparent hidden">
    <div class="bg-white rounded-lg p-6 w-full max-w-md text-[#07203b] modal-card">
      <div class="flex justify-between items-start">
        <h3 class="text-lg font-semibold">Berhasil</h3>
      </div>
      <p id="deleteSuccessText" class="mt-4">Pesan berhasil dihapus.</p>
    </div>
  </div>

  <!-- Confirmation modal (replaces native confirm()) -->
  <div id="confirmModal" class="fixed inset-0 flex items-center justify-center bg-transparent hidden">
    <div class="bg-white rounded-lg p-6 w-full max-w-md text-[#07203b] modal-card">
      <div class="flex justify-between items-start">
        <h3 id="confirmModalTitle" class="text-lg font-semibold">Konfirmasi</h3>
        <button id="confirmModalClose" class="text-gray-500 hover:text-gray-700">&times;</button>
      </div>
      <p id="confirmModalText" class="mt-4">Apakah Anda yakin?</p>
      <div class="mt-4 text-right">
        <button id="confirmModalCancel" class="px-4 py-2 border rounded mr-2">Cancel</button>
        <button id="confirmModalOk" class="px-4 py-2 bg-[#07203b] text-white rounded">OK</button>
      </div>
    </div>
  </div>

  {{-- server data for frontend (kept in a data attribute to avoid editor JS lint noise) --}}
  <div id="laravel-data" style="display:none"
       data-json="{{ e(json_encode([
         'apiBase' => url('/api'),
         'userId' => auth()->id(),
         'shareSlug' => optional(auth()->user())->share_slug,
         'confessions' => isset($initialConfessions) ? $initialConfessions : null,
       ], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)) }}"></div>
  <script>
    document.addEventListener('DOMContentLoaded', function(){
      const copyBtn = document.getElementById('copyShare');
      if(copyBtn){
      copyBtn.addEventListener('click', function(){
          const input = document.getElementById('shareUrl');
          if(!input) return;
          const text = input.value;
          const shareLink = document.getElementById('shareLink');
          if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(() => {
              copyBtn.textContent = 'Copied';
              if (shareLink) { shareLink.href = text; shareLink.classList.remove('hidden'); }
              setTimeout(()=> copyBtn.textContent = 'Copy', 2000);
            }).catch(()=>{
              // fallback to execCommand
              try{
                input.select();
                input.setSelectionRange(0, 99999);
                document.execCommand('copy');
                copyBtn.textContent = 'Copied';
                if (shareLink) { shareLink.href = text; shareLink.classList.remove('hidden'); }
                setTimeout(()=> copyBtn.textContent = 'Copy', 2000);
              }catch(e){
                window.prompt('Copy this URL', text);
              }
            });
          } else {
            try{
              input.select();
              input.setSelectionRange(0, 99999);
              document.execCommand('copy');
              copyBtn.textContent = 'Copied';
              if (shareLink) { shareLink.href = text; shareLink.classList.remove('hidden'); }
              setTimeout(()=> copyBtn.textContent = 'Copy', 2000);
            }catch(e){
              window.prompt('Copy this URL', text);
            }
          }
        });
      }
    });
  </script>
@endsection
