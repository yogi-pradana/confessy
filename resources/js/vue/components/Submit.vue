<template>
  <div class="w-full max-w-lg p-6 bg-white rounded text-[#07203b]">
    <h1 class="text-2xl font-semibold mb-4">Kirim Confession Anonim (Vue)</h1>

    <p v-if="recipient && recipient.name" class="text-sm text-gray-600 mb-2">Mengirim untuk: <strong>{{ recipient.name }}</strong></p>
    <p class="text-sm text-gray-600 mb-4">Tulis curahan hati Anda. Pesan akan dikirim sebagai anonim.</p>

    <form @submit.prevent="send" id="submitForm">
      <div>
        <label class="block text-sm text-[#07203b]">Confession</label>
        <textarea v-model="message" required rows="5" class="w-full border rounded px-3 py-2 text-[#07203b] placeholder-gray-500 bg-white"></textarea>
      </div>
      <div class="mt-3">
        <label class="block text-sm text-[#07203b]">Email (opsional)</label>
        <input v-model="email_pengirim" type="email" placeholder="contoh@domain.com" class="w-full border rounded px-3 py-2 text-[#07203b] placeholder-gray-500 bg-white" autocomplete="email" />
        <p class="text-xs text-gray-500 mt-1">Masukkan email jika Anda ingin menerima balasan. Email bersifat opsional dan hanya digunakan untuk mengirim balasan.</p>
      </div>
      <div class="mt-3 flex justify-end">
        <a href="/" class="px-4 py-2 border rounded mr-2">Back</a>
        <button :disabled="sending" type="submit" class="px-4 py-2 bg-[#07203b] text-white rounded">{{ sending ? 'Sending…' : 'Send' }}</button>
      </div>
    </form>

    <p v-if="feedback" class="mt-4 text-sm">{{ feedback }}</p>

    <!-- Success modal (passive, auto-dismiss) -->
    <div v-if="showSuccess" class="fixed inset-0 flex items-center justify-center bg-transparent">
      <div class="bg-white rounded-lg p-6 w-full max-w-md text-[#07203b] modal-card">
        <div class="flex justify-between items-start">
          <h3 class="text-lg font-semibold">Terima kasih!</h3>
        </div>
        <p class="mt-4">Confession berhasil terkirim.</p>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios'
export default {
  data() { return { message: '', email_pengirim: '', feedback: '', sending: false, showSuccess: false, recipient: null } },
  mounted() {
    // read server-injected recipient data if present
    try {
      const el = document.getElementById('recipient-data')
      if (el && el.dataset && el.dataset.json) {
        this.recipient = JSON.parse(el.dataset.json)
      }
    } catch (e) { console.debug('Failed to parse recipient-data', e) }
  },
  methods: {
    async send() {
      if (this.sending) return
      this.sending = true
      this.feedback = 'Sending...'
      let endpoint = '/api/confessions'
      const payload = { message: this.message }
      if (this.email_pengirim) payload.email_pengirim = this.email_pengirim

      try {
        if (this.recipient && this.recipient.id) {
          endpoint = '/api/users/' + encodeURIComponent(this.recipient.id) + '/confessions'
        } else {
          const m = window.location.pathname.match(/\/r\/([^\/]+)/)
          if (m) payload.recipient_slug = decodeURIComponent(m[1])
        }

        const res = await axios.post(endpoint, payload, { headers: { Accept: 'application/json' } })
        // success
        this.feedback = 'Confession sent — thank you!'
        if (res && res.data && res.data.id) this.feedback += ' (id: ' + res.data.id + ')'
        this.message = ''
        this.email_pengirim = ''

        // show passive success modal and dim page
        this.showSuccess = true
        try { document.body.classList.add('page-dim') } catch (e) {}
        setTimeout(() => {
          this.showSuccess = false
          try { document.body.classList.remove('page-dim') } catch (e) {}
        }, 2000)
      } catch (err) {
        console.error('Send failed', err)
        this.feedback = 'Failed to send confession'
      } finally {
        this.sending = false
        setTimeout(() => { this.feedback = '' }, 2000)
      }
    }
  }
}
</script>

<style scoped>
</style>
