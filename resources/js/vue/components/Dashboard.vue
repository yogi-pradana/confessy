<template>
  <div>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <section class="col-span-2 bg-white rounded p-6 text-[#07203b]">
        <h2 class="text-2xl font-semibold mb-4">Confessions (Vue)</h2>
        <div id="confessions-list">
          <p v-if="loading" class="text-sm text-gray-500">Loading...</p>
          <div v-else>
            <article v-for="c in confessions" :key="c.id" class="mb-4 p-4 border rounded bg-[#f8fafc]">
              <div class="flex justify-between items-start">
                <div>
                  <p class="text-sm text-gray-700">{{ c.message }}</p>
                  <p class="text-xs text-gray-500 mt-2">Status: {{ c.status || 'n/a' }}</p>
                </div>
                <div class="flex gap-2 items-center">
                  <button @click="openReply(c)" class="reply-btn bg-[#06263a] text-white px-3 py-1 rounded">Reply</button>
                  <button @click="toggleFavorite(c)" class="fav-btn border px-3 py-1 rounded">{{ c.favorited ? 'Unfav' : 'Fav' }}</button>
                  <button @click="confirmDelete(c)" class="delete-btn border px-3 py-1 rounded text-red-600">Delete</button>
                </div>
              </div>
            </article>
            <p v-if="confessions.length === 0" class="text-sm text-gray-500">No confessions yet.</p>
          </div>
        </div>
      </section>

      <aside class="bg-white rounded p-6 text-[#07203b]">
        <h3 class="text-lg font-medium mb-3">Quick Actions</h3>
        <button id="refresh-btn" @click="fetch" class="w-full bg-[#06263a] text-white py-2 rounded mb-3">Refresh</button>
        <button id="delete-all-btn" @click="confirmDeleteAll" class="w-full bg-red-600 text-white py-2 rounded mb-3">Delete all confessions</button>
        <form method="GET" :action="logoutUrl">
          <button type="submit" class="w-full bg-red-600 text-white py-2 rounded">Logout</button>
        </form>

        <div id="share-block" class="mt-3 p-3 border rounded bg-gray-50 text-sm text-[#07203b]">
          <div class="mb-2 font-medium">Share link</div>
          <div class="flex flex-col gap-2">
            <input id="shareUrl" readonly class="w-full px-2 py-1 border rounded bg-white text-sm" :value="shareUrl || ''" placeholder="Belum tersedia" />
            <div class="flex gap-2">
              <button id="copyShare" :disabled="!shareUrl" @click.prevent="copyShare" :class="['px-3 py-1 rounded', shareUrl ? 'bg-[#06263a] text-white' : 'bg-gray-200 text-gray-600 cursor-not-allowed']">Copy</button>
              <a id="shareLink" :href="shareUrl || '#'" :class="['px-3 py-1 border rounded', shareUrl ? 'bg-white text-[#06263a]' : 'bg-gray-100 text-gray-600 pointer-events-none']" target="_blank" rel="noopener">Open</a>
            </div>
          </div>
          <p class="text-xs text-gray-500 mt-2">Bagikan link ini agar orang lain bisa mengirim confession untuk Anda secara anonim.</p>
        </div>
      </aside>
    </div>

    <!-- Favorites box -->
    <div class="mt-6">
      <div class="bg-white rounded p-6 text-[#07203b]">
        <h2 class="text-2xl font-semibold mb-4">Favorites</h2>
        <div id="favorites-list">
          <p v-if="favLoading" class="text-sm text-gray-500">Loading favorites...</p>
          <div v-else>
            <article v-for="f in favorites" :key="f.id" class="mb-3 p-3 border rounded bg-[#f8fafc]">
              <div class="flex justify-between items-start">
                <div>
                  <p class="text-sm text-gray-700">{{ f.message }}</p>
                </div>
                <div class="flex gap-2">
                  <button @click="unfavorite(f.id)" class="fav-unfav-btn border px-3 py-1 rounded">Unfav</button>
                  <button @click="openReply(f)" class="reply-fav-btn bg-[#06263a] text-white px-3 py-1 rounded">Reply</button>
                </div>
              </div>
            </article>
            <p v-if="favorites.length === 0" class="text-sm text-gray-500">No favorites yet.</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Reply modal -->
    <div v-if="showReplyModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center">
      <div class="bg-white text-[#07203b] rounded p-6 w-full max-w-lg modal-card">
        <h4 class="font-semibold mb-2">Reply</h4>
        <p id="reply-confession-text" class="text-sm mb-3">{{ replyTarget?.message }}</p>
        <textarea v-model="replyText" id="reply-input" class="w-full border rounded p-2 mb-3" rows="4"></textarea>
        <div class="flex justify-end gap-2">
          <button @click="closeReply" class="px-3 py-1 border rounded">Cancel</button>
          <button @click="sendReply" class="px-3 py-1 bg-[#06263a] text-white rounded">Send</button>
        </div>
      </div>
    </div>

    <!-- Success modals and confirm modal -->
    <div v-if="showReplySuccess" class="fixed inset-0 flex items-center justify-center bg-transparent">
      <div class="bg-white rounded-lg p-6 w-full max-w-md text-[#07203b] modal-card">
        <h3 class="text-lg font-semibold">Berhasil</h3>
        <p class="mt-4">Balasan berhasil dikirim.</p>
      </div>
    </div>

    <div v-if="showDeleteSuccess" class="fixed inset-0 flex items-center justify-center bg-transparent">
      <div class="bg-white rounded-lg p-6 w-full max-w-md text-[#07203b] modal-card">
        <h3 class="text-lg font-semibold">Berhasil</h3>
        <p id="deleteSuccessText" class="mt-4">{{ deleteSuccessText }}</p>
      </div>
    </div>

    <div v-if="showConfirm" class="fixed inset-0 flex items-center justify-center bg-transparent">
      <div class="bg-white rounded-lg p-6 w-full max-w-md text-[#07203b] modal-card">
        <div class="flex justify-between items-start">
          <h3 class="text-lg font-semibold">{{ confirmTitle }}</h3>
          <button @click="cancelConfirm" class="text-gray-500 hover:text-gray-700">&times;</button>
        </div>
        <p class="mt-4">{{ confirmText }}</p>
        <div class="mt-4 text-right">
          <button @click="cancelConfirm" class="px-4 py-2 border rounded mr-2">Cancel</button>
          <button @click="okConfirm" class="px-4 py-2 bg-[#07203b] text-white rounded">OK</button>
        </div>
      </div>
    </div>
  </div>
</template>

    <script>
    import axios from 'axios'

    export default {
      data() {
        return {
          confessions: [],
          loading: true,
          favorites: [],
          favLoading: false,
          showShare: false,
          shareUrl: '',
          logoutUrl: '/logout',
          // reply modal
          showReplyModal: false,
          replyTarget: null,
          replyText: '',
          showReplySuccess: false,
          // delete success
          showDeleteSuccess: false,
          deleteSuccessText: '',
          // confirm modal
          showConfirm: false,
          confirmTitle: 'Konfirmasi',
          confirmText: 'Apakah Anda yakin?',
          confirmResolve: null
        }
      },
      methods: {
        getClient() {
          if (window.ConfesyAPI && window.ConfesyAPI.api) return window.ConfesyAPI.api
          const token = localStorage.getItem('confesy_api_token')
          if (token) axios.defaults.headers.common['Authorization'] = `Bearer ${token}`
          return axios
        },
        async fetch() {
          this.loading = true
          try {
            // prefer server-injected data if available
            const ldEl = document.getElementById('laravel-data')
            if (ldEl && ldEl.dataset && ldEl.dataset.json) {
              const ld = JSON.parse(ldEl.dataset.json)
              if (ld && ld.confessions) {
                this.confessions = Array.isArray(ld.confessions) ? ld.confessions : (ld.confessions.data || [])
                this.loading = false
                return
              }
              // prefer a server-provided share slug if present, otherwise fallback to userId
              if (ld) {
                if (ld.shareSlug) {
                  this.shareUrl = window.location.origin + '/r/' + ld.shareSlug
                  this.showShare = true
                } else if (ld.userId) {
                  this.shareUrl = window.location.origin + '/r/' + ld.userId
                  this.showShare = true
                }
              }
            }

            const client = this.getClient()
            // try to fetch current user via API (works for token or session) to obtain share_slug
            try {
              const meRes = await client.get('/api/user')
              const me = meRes && meRes.data ? (meRes.data.user || meRes.data) : null
              if (me && me.share_slug) {
                this.shareUrl = window.location.origin + '/r/' + me.share_slug
                this.showShare = true
              }
            } catch (e) {
              // ignore - user may be unauthenticated for this request
            }
            const res = await client.get('/api/confessions')
            const list = Array.isArray(res.data) ? res.data : (res.data && res.data.data) ? res.data.data : []
            this.confessions = list.filter(c => !c.favorited)

            // If we still don't have a shareUrl, try to compute from confessions or common fields
            if (!this.shareUrl && this.confessions.length > 0) {
              const first = this.confessions[0]
              const tryKeys = [
                ['to','slug'], ['recipient','slug'], ['recipient_slug'], ['share_slug'],
                ['user','slug'], ['user','username'], ['owner','slug'], ['owner','username'], ['slug']
              ]
              let found = null
              for (const key of tryKeys) {
                if (Array.isArray(key)) {
                  let obj = first
                  for (const k of key) {
                    if (!obj) { obj = null; break }
                    if (obj[k] !== undefined) obj = obj[k]
                    else { obj = null; break }
                  }
                  if (obj) { found = obj; break }
                } else {
                  if (first[key] !== undefined) { found = first[key]; break }
                }
              }
              if (found) {
                // sanitize and form url
                const slug = String(found)
                this.shareUrl = window.location.origin + '/r/' + slug
                this.showShare = true
              }
            }
          } catch (e) {
            console.error('Failed to fetch confessions', e)
            this.confessions = []
          }
          this.loading = false
          this.fetchFavorites()
        },
        async fetchFavorites() {
          this.favLoading = true
          try {
            const client = this.getClient()
            const res = await client.get('/api/favorites')
            const items = Array.isArray(res.data) ? res.data : (res.data && res.data.data) ? res.data.data : []
            this.favorites = items.map(i => (i && i.confession) ? i.confession : i)
          } catch (e) {
            console.error('Failed to load favorites', e)
            this.favorites = []
          }
          this.favLoading = false
        },
        openReply(conf) {
          this.replyTarget = conf
          this.replyText = ''
          this.showReplyModal = true
          try { document.body.classList.add('page-dim') } catch (e) {}
        },
        closeReply() {
          this.showReplyModal = false
          try { document.body.classList.remove('page-dim') } catch (e) {}
        },
        async sendReply() {
          if (!this.replyTarget) return
          try {
            const client = this.getClient()
            await client.post(`/api/confessions/${this.replyTarget.id}/reply`, { message: this.replyText })
            this.showReplyModal = false
            this.showReplySuccess = true
            try { document.body.classList.remove('page-dim') } catch (e) {}
            setTimeout(() => this.showReplySuccess = false, 2000)
          } catch (e) { console.error('Reply failed', e) }
        },
        async toggleFavorite(conf) {
          try {
            const client = this.getClient()
            if (conf.favorited) {
              await client.delete(`/api/confessions/${conf.id}/favorite`)
            } else {
              await client.post(`/api/confessions/${conf.id}/favorite`)
            }
            await this.fetch()
          } catch (e) { console.error('Favorite toggle failed', e) }
        },
        async unfavorite(id) { try { const client = this.getClient(); await client.delete(`/api/confessions/${id}/favorite`); await this.fetch() } catch (e) { console.error(e) } },
        confirmDelete(conf) {
          this.showConfirmDialog('Hapus pesan', 'Apakah Anda yakin ingin menghapus pesan ini?').then(async ok => {
            if (!ok) return
            try {
              const client = this.getClient()
              await client.delete(`/api/confessions/${conf.id}`)
              this.deleteSuccessText = 'Pesan berhasil dihapus.'
              this.showDeleteSuccess = true
              setTimeout(() => this.showDeleteSuccess = false, 2000)
              await this.fetch()
            } catch (e) { console.error('Delete failed', e) }
          })
        },
        confirmDeleteAll() {
          this.showConfirmDialog('Hapus semua', 'Apakah Anda yakin ingin menghapus semua confession?').then(async ok => {
            if (!ok) return
            try {
              const ids = this.confessions.map(c => c.id)
              const client = this.getClient()
              for (const id of ids) {
                await client.delete(`/api/confessions/${id}`)
              }
              this.deleteSuccessText = 'Semua pesan berhasil dihapus.'
              this.showDeleteSuccess = true
              setTimeout(() => this.showDeleteSuccess = false, 2000)
              await this.fetch()
            } catch (e) { console.error('Bulk delete failed', e) }
          })
        },
        showConfirmDialog(title, text) {
          this.confirmTitle = title || 'Konfirmasi'
          this.confirmText = text || 'Apakah Anda yakin?'
          this.showConfirm = true
          return new Promise(resolve => {
            this.confirmResolve = resolve
          })
        },
        okConfirm() {
          this.showConfirm = false
          if (this.confirmResolve) this.confirmResolve(true)
          this.confirmResolve = null
        },
        cancelConfirm() {
          this.showConfirm = false
          if (this.confirmResolve) this.confirmResolve(false)
          this.confirmResolve = null
        },
        copyShare() {
          if (!this.shareUrl) {
            // try to compute from user id
            const ldEl = document.getElementById('laravel-data')
            if (ldEl && ldEl.dataset && ldEl.dataset.json) {
              try { const ld = JSON.parse(ldEl.dataset.json); if (ld && ld.userId) this.shareUrl = window.location.origin + '/r/' + ld.userId } catch(e){}
            }
          }
          if (!this.shareUrl) return
          navigator.clipboard?.writeText(this.shareUrl).then(() => {
            this.showShare = true
          }).catch(() => { alert('Copy failed') })
        }
      },
      mounted() {
        this.fetch()
      }
      ,
      watch: {
        shareUrl(val) {
          try { this.showShare = !!val } catch(e) { this.showShare = false }
        }
      }
    }
    </script>

    <style scoped>
    </style>
