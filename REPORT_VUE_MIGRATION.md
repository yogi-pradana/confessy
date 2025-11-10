## Laporan Singkat: Migrasi Frontend ke Vue 3 (Confessy)

Laporan ini berisi langkah-langkah utama yang saya lakukan untuk menambahkan Vue 3 sebagai frontend ke proyek Confessy. Untuk tiap proses ada 1 gambar (placeholder) dan 1 paragraf penjelasan singkat dalam bahasa yang sederhana.

---

### 1) Pasang dependency (npm install)

![Gambar 1 - Install dependency](docs/images/01-install-deps.png)

Proses: Menginstal dependensi frontend (Vue, Vite, plugin-vue) dengan npm. Perintah utama yang dipakai adalah `npm install` (kadang perlu `--legacy-peer-deps` bila ada konflik peer). Setelah selesai, folder `node_modules` berisi paket yang diperlukan untuk development dan build.

Perintah contoh:
```
# jalankan instalasi dependency
npm install --legacy-peer-deps
```

---

### 2) Konfigurasi Vite & Vue

![Gambar 2 - Konfigurasi Vite](docs/images/02-vite-config.png)

Proses: Menambahkan dan mengatur `vite.config.js` untuk mendukung SFC Vue dan integrasi dengan Laravel (laravel-vite-plugin). Di file ini juga ditentukan entry point (mis. `resources/js/vue/main.js`) agar Vite dapat membundle aplikasi Vue.

---

### 3) Membuat komponen Vue (Dashboard & Submit)

![Gambar 3 - Komponen Dashboard & Submit](docs/images/03-components.png)

Proses: Membuat Single File Components (SFC) seperti `Dashboard.vue` dan `Submit.vue` di `resources/js/vue/components/`. Komponen ini menggantikan sebagian UI yang sebelumnya di-render dengan Blade: Dashboard sekarang mengambil data via API dan merender daftar confession, favorites, dan quick actions secara dinamis.

---

### 4) Update Blade: mount point & `laravel-data`

![Gambar 4 - Mount point di Blade](docs/images/04-blade-mount.png)

Proses: Mengubah template Blade (`resources/views/dashboard.blade.php` dan `submit.blade.php`) untuk menyisakan mount point `<div id="vue-app"></div>` dan sebuah elemen tersembunyi `#laravel-data` yang menyimpan data awal (seperti `apiBase`, `userId`, `shareSlug`) dalam attribute `data-json`. Vue membaca `laravel-data` untuk state awal.

---

### 5) CSRF dan Auth handling

![Gambar 5 - CSRF dan Auth](docs/images/05-auth-csrf.png)

Proses: Menangani dua alur otentikasi — session-based (Sanctum cookies + X-CSRF-TOKEN) dan token-based (Bearer token di localStorage). Saya memperbarui `resources/js/bootstrap.js` supaya axios otomatis menyertakan header CSRF, dan komponen Vue mengecek `localStorage.confesy_api_token` bila tersedia.

---

### 6) Menjalankan Dev Server (Vite) dan Laravel

![Gambar 6 - Menjalankan Vite & Laravel](docs/images/06-run-dev.png)

Proses: Menjalankan Vite dev server (`npm run dev`) untuk HMR dan `php artisan serve` untuk backend. Setelah Vite aktif, halaman Laravel memuat file JS dari Vite (dev) sehingga perubahan SFC dapat langsung terlihat di browser.

Perintah contoh:
```
# jalankan vite
npm run dev
# jalankan laravel
php artisan serve --host=127.0.0.1 --port=8000
```

---

### 7) Build produksi

![Gambar 7 - Build produksi (npm run build)](docs/images/07-build.png)

Proses: Setelah selesai development, jalankan `npm run build` untuk menghasilkan file statis di `public/build`. Laravel akan memakai file hasil build ini saat tidak menjalankan Vite. Build ini juga meminify kode agar lebih efisien.

Perintah contoh:
```
npm run build
php artisan config:clear
php artisan view:clear
```

---

### 8) Verifikasi fitur utama

![Gambar 8 - Verifikasi fitur: submit, favorites, share link](docs/images/08-verify.png)

Proses: Mengecek fungsionalitas utama: men-submit confession publik, melihat daftar confession di Dashboard (API auth diperlukan), memindahkan ke Favorites, mengirim balasan, menghapus, dan melihat share link. Untuk masing-masing fitur saya cek UI dan network response di DevTools.

---

### 9) Troubleshooting umum

![Gambar 9 - Troubleshoot contoh error Node/Vite](docs/images/09-troubleshoot.png)

Paragraf singkat: Masalah yang umum ditemui meliputi versi Node yang tidak cocok, konflik peer dependency saat `npm install`, dan error CSRF (419) saat memakai session. Solusi: pakai nvm untuk versi Node yang sesuai, pakai `--legacy-peer-deps` bila perlu, dan set header `X-CSRF-TOKEN` pada axios.

---

### 10) Rekomendasi & langkah selanjutnya

![Gambar 10 - Rekomendasi lanjutan](docs/images/10-next-steps.png)

Paragraf singkat: Setelah migrasi ini, saya sarankan menambahkan dokumentasi untuk developer (cara setup), menambahkan CI untuk build & test, serta menyediakan script Docker/Sail agar lingkungan development konsisten. Juga pertimbangkan endpoint khusus `api/user/share` untuk memberikan share_url langsung.

---

## Petunjuk menambahkan gambar
- Simpan screenshot ke `docs/images/` dengan nama sesuai placeholder (`01-install-deps.png`, dst.).
- Jika Anda ingin saya memasukkan gambar aktual ke repo, unggah file dan beri tahu saya nama filenya.

## Lokasi file
File laporan ini dibuat di: `REPORT_VUE_MIGRATION.md` pada root project.

Jika Anda ingin saya juga membuat versi PDF atau menambahkan screenshot actual, beri tahu saya dan saya akan menambahkan file ke repo.
