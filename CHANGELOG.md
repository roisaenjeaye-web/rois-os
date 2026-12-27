# Changelog - ROS-OS

## [2026-12-27]
- Initial deployment on VPS.
- Integrasi dengan Hermes Agent (Telegram/WhatsApp).
- Snaps (struk/transfer/jadwal) disimpan via vision Snap-to-DB.
- Automated Campus Scraper: command `rois:campus-sync` (ICS + Google Classroom) + key `CAMPUS_ICS_URL`/`GOOGLE_*` didokumentasikan di `.env`; terjadwal via cron VPS (`mode=morning`) & GitHub Actions.
