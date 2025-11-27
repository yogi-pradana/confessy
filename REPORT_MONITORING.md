# Laporan Implementasi Monitoring: cAdvisor, Prometheus, dan Grafana

Dokumen ini menjelaskan secara lengkap langkah, konfigurasi, hasil, dan rekomendasi pada penerapan fitur monitoring menggunakan cAdvisor, Prometheus, dan Grafana ke dalam stack Docker Laravel pada repository `confessy`.

**Ringkasan Singkat**
- Tujuan: Menambahkan observability untuk lingkungan Docker Laravel sehingga metrik container (CPU, memory, I/O) dan status layanan dapat dipantau.
- Komponen yang ditambahkan: `cAdvisor` (collector), `Prometheus` (time-series DB & scrapper), `Grafana` (visualisasi + provisioning datasource).
- Files baru utama:
  - `docker-compose.monitoring.yml` — compose file untuk Prometheus, cAdvisor, Grafana
  - `monitoring/prometheus/prometheus.yml` — konfigurasi scrape Prometheus
  - `monitoring/grafana/provisioning/datasources/datasource.yml` — provisioning datasource Grafana
  - `README-monitoring.md` — panduan menjalankan dan verifikasi
  - `REPORT_MONITORING.md` — (file ini)

**1. Arsitektur & Aliran Data**
- cAdvisor berjalan sebagai container dan mengekspos endpoint `/metrics` pada port `8080`.
- Prometheus di-deploy sebagai container yang dikonfigurasi untuk melakukan scrape `cadvisor:8080` dan dirinya sendiri pada `prometheus:9090`.
- Grafana dijalankan sebagai container dan provisioning datasource dibuat menunjuk ke `http://prometheus:9090` sehingga dashboard dapat menggunakan data Prometheus.
- Semua service berjalan dalam `docker network` yang sama (`confessy_net`) agar nama service (mis. `cadvisor`, `prometheus`) dapat diresolve.

**2. File yang Ditambahkan / Diubah**
- `docker-compose.monitoring.yml`
  - Menambahkan service `prometheus`, `cadvisor`, `grafana`.
  - Meng-mount konfigurasi Prometheus dan provisioning Grafana dari folder `monitoring/`.
  - Membuat volume `prometheus_data` dan `grafana_data`.
- `monitoring/prometheus/prometheus.yml`
  - `scrape_interval` 15s
  - job `prometheus` (self) dan job `cadvisor` target `cadvisor:8080`.
- `monitoring/grafana/provisioning/datasources/datasource.yml`
  - Mendaftarkan datasource `Prometheus` dengan `url: http://prometheus:9090`.
- `README-monitoring.md`
  - Instruksi menjalankan (PowerShell), build, verifikasi, dan troubleshooting.

**3. Detail Konfigurasi**
- `docker-compose.monitoring.yml` (penting):
  - Grafana env `GF_SECURITY_ADMIN_USER=admin` dan `GF_SECURITY_ADMIN_PASSWORD=admin` (default; segera ubah untuk produksi).
  - cAdvisor dijalankan dengan beberapa mount readonly ke rootfs, `/var/run`, `/sys`, dan `/var/lib/docker` agar dapat membaca metric container.
  - Prometheus mengambil file `monitoring/prometheus/prometheus.yml` dari host.

- `prometheus.yml` contoh:
```yaml
global:
  scrape_interval: 15s
scrape_configs:
  - job_name: 'prometheus'
    static_configs:
      - targets: ['localhost:9090']
  - job_name: 'cadvisor'
    metrics_path: /metrics
    static_configs:
      - targets: ['cadvisor:8080']
```

- `datasource.yml` Grafana provisioning:
```yaml
apiVersion: 1
datasources:
  - name: Prometheus
    type: prometheus
    access: proxy
    url: http://prometheus:9090
    isDefault: true
```

**4. Langkah Deploy (Summary / PowerShell-ready)**
1. Di root project:
```powershell
cd 'D:\SEMESTER 5\KONTRUKSI DAN EVOLUSI PERANGKAT LUNAK\confessy'
docker-compose -f docker-compose.yml -f docker-compose.monitoring.yml build --no-cache
docker-compose -f docker-compose.yml -f docker-compose.monitoring.yml up -d --build
```
2. Periksa container:
```powershell
docker ps --filter "name=confessy_" --format "table {{.Names}}\t{{.Status}}\t{{.Ports}}"
```
3. Verifikasi:
  - Prometheus: `http://localhost:9090/targets`
  - cAdvisor: `http://localhost:8080/metrics`
  - Grafana: `http://localhost:3000/` (login `admin`/`admin`)

**5. Cara Verifikasi dan Tes Fungsional (Langkah demi langkah)**
- Pastikan semua container `Up` dengan `docker ps`.
- Pastikan Prometheus menandai `cadvisor` sebagai `UP`: buka `http://localhost:9090/targets` atau gunakan API `http://localhost:9090/api/v1/targets`.
- Cek endpoint metrics `http://localhost:8080/metrics` dan cari metrik `container_*`.
- Login ke Grafana (`http://localhost:3000/`) dan pastikan Data Source `Prometheus` terdaftar (Configuration → Data Sources).
- Import dashboard cAdvisor dari Grafana.com (carilah dashboard community untuk cAdvisor) dan lihat waktu-nyata metric container.

**6. Troubleshooting Umum yang Ditemui**
- cAdvisor mount errors on Windows: pada host Windows native, beberapa mount (mis. `/var/lib/docker`) tidak tersedia/memerlukan privilege; solusi: jalankan Docker pada WSL2 atau host Linux.
- Prometheus tidak menemukan cadvisor: pastikan kedua container menggunakan `confessy_net` dan target di `prometheus.yml` adalah `cadvisor:8080`.
- Laravel app gagal konek ke DB saat migrate: pastikan `DB_HOST=db` pada `.env` atau set env pada service `app` di `docker-compose.yml`, dan tunggu MySQL selesai inisialisasi sebelum migrate.

**7. Keamanan & Rekomendasi Produksi**
- Ganti password default Grafana dan batasi akses (reverse proxy + auth). Ubah `GF_SECURITY_ADMIN_PASSWORD` di `docker-compose.monitoring.yml`.
- Non-ekspos Grafana/Prometheus langsung ke internet; pakai reverse proxy dengan TLS, dan autentikasi.
- Backup volume Prometheus & Grafana (`prometheus_data`, `grafana_data`) dan pertimbangkan long-term storage untuk metrics.
- Untuk skala: gunakan Prometheus federation atau remote_write ke penyimpanan jangka panjang (Cortex/Thanos).

**8. Next Steps / Peningkatan**
- Tambahkan `node_exporter` untuk metrik host Linux, atau `windows_exporter` untuk host Windows.
- Provisioning dashboard Grafana otomatis (taruh JSON di `monitoring/grafana/provisioning/dashboards/`). Saya bisa menambahkan contoh dashboard provisioning.
- Tambahkan healthchecks pada `docker-compose.yml` untuk service penting (`app`, `db`) agar `docker ps` menunjukkan `healthy`.
- Buat playbook restart/backup untuk Prometheus & Grafana.

**9. Lampiran (Perintah & File)**
- Semua file konfigurasi monitoring berada di folder `monitoring/` dan `docker-compose.monitoring.yml` di root.
- File panduan `README-monitoring.md` ada di root untuk langkah cepat dan troubleshooting.

-- Laporan selesai --

Dokumen ini juga disimpan di `REPORT_MONITORING.md` (lokal repository). Jika Anda ingin saya menambahkan provisioning dashboard atau healthchecks, beri tahu dan saya akan patch file `docker-compose.yml` / menambah file provisioning.
