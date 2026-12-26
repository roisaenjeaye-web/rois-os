# ROS-OS (Rois Operating System)

Sistem operasi pribadi berbasis Laravel 13 + TiDB Cloud.

## Modul
- **Scholarship**: Jadwal kuliah dan tugas (Classroom/SIAKAD).
- **Fitness**: Workout tracking.
- **Gamification**: Goals & progress.
- **Trading**: Log transaksi (tidak sensitif).
- **Notes**: Catatan pribadi.

## Attachment: Rois-hub
Integrasi dengan Hermes Agent untuk:
- Jadwal harian, dikonfirmasi via Telegram/WhatsApp.
- Snaps (struk/transfer/jadwal) ditangkap lewat vision, lalu dikirimkan ke Hermes untuk disimpan ke DB.

## Development & CI/CD
Proyek ini menggunakan GitHub Actions untuk:
- Schedule cron job (morning/noon/urgent/weekly/monthly/tick).
- Campus scraper untuk ambil jadwal/konten kampus.

### GitHub Secrets yang Dibutuhkan:
- `APP_URL`: URL produksi aplikasi.
- `CRON_SECRET`: Token otorisasi untuk endpoint `/api/cron/run`.
- Opsional untuk campus scraper:
  - `CAMPUS_PORTAL_URL`
  - `CAMPUS_USERNAME`
  - `CAMPUS_PASSWORD`

## Deployment
Deployment dilakukan secara manual atau melalui manual approval pada branch `main`.
