# KAMERAKITA.ID — CLEANUP & HARDENING PLAN

## ATURAN EKSEKUSI AI (WAJIB)
- Kerjakan **HANYA 1 PHASE** per sesi. JANGAN lanjut ke phase berikutnya sebelum saya cek dan setujui.
- DILARANG membuat skrip Python (`patch_*.py`) untuk mengedit file PHP/Blade/JS. Edit file secara langsung.
- DILARANG melakukan refactor fitur lain di luar scope phase yang diminta.
- Wajib jalankan perintah verifikasi di akhir setiap phase dan laporkan hasilnya.

---

## PHASE 1: Repo Hygiene & Privasi Data (Zero Logic Change)
- [x] Pastikan file Excel data peserta (`public/assets/Team Nanda...xlsx`) dipindah ke `storage/app/templates/` (jangan di `public/`).
- [x] Hapus semua file sampah di root: `patch*.py`, `remove_js.py`, `temp.js`, `temp.txt`, `temp_old.blade.php`, `test.php`, `tinker_test.php`, `test_summary.txt`, `tests_log.txt`, `fix_en.php`, `fix_id.php`, `filter_form.html`, `Kotnes.md`.
- [x] Hapus tracking Git untuk `.agents/mcp-bridge/node_modules/` dan `graphify-out/`.
- [x] Update `.gitignore` agar memblokir: `.agents/`, `graphify-out/`, `patch_*.py`, `*.bat`, `temp*`, `tests_log.txt`, `test_summary.txt`.
- **Verifikasi:** Jalankan `git status` — pastikan root bersih dan tidak ada file di dalam `app/` atau `resources/` yang berubah.

## PHASE 2: Critical Production Bugfixes
- [x] Di `ExportPayrollDataController.php`, perbaiki path case-sensitive `'Assets/'` dan arahkan ke lokasi template baru di `storage/app/templates/`.
- [x] Di `EditRejectedVideoWorkReportController.php`, ubah seluruh JSON error response dari HTTP `200` ke status standar (`422` untuk validasi, `413` untuk payload terlalu besar, `500` untuk error server) agar konsisten dengan `SubmitVideoWorkReportController`.
- [x] Di `composer.json`, ganti semua versi wildcard `"*"` (`laravel/mcp`, `laravel/passport`, `webpush`) dengan constraint versi spesifik sesuai `composer.lock`, dan pindahkan `laravel/telescope` ke `require-dev`.
- **Verifikasi:** Jalankan `composer validate` dan cek sintaks PHP (`php -l`) pada file yang diubah.

## PHASE 3: Hijaukan Automated Test Suite
- [x] Perbaiki `database/factories/PartnerFactory.php`: hapus kolom legacy `account_number` dan `account_owner_name` yang sudah di-drop di migrasi.
- [x] Jalankan `php artisan test` dan perbaiki test yang gagal satu per satu (mulai dari `PartnerFactory` errors).
- **Verifikasi:** `php artisan test` wajib **100% PASSED** sebelum masuk ke Phase 4.

## PHASE 4: Pembersihan Kode Mati & Duplikasi (Butuh Konfirmasi Manual)
- [x] Cek apakah `FilePondReportUploadController` masih dipakai di route aktif; jika tidak, hapus controller & view-nya. *(Audit: `FilePondReportUploadController` masih AKTIF di `routes/web.php` sehingga dipertahankan; yang 100% kode mati adalah `SimpleReportUploadController.php` & `resources/views/reports/simple-create.blade.php`, keduanya telah dihapus).*
- [x] Cek apakah `ClientInvoice` sudah 100% termigrasi ke `Invoice`; jika ya, tandai deprecated/hapus. *(Audit: tidak dipakai di route/view/controller aktif, namun masih direferensikan oleh command `MigrateInvoicesData.php` sehingga ditunda/dipertahankan).*
- [x] Audit `EventController.php` (hardcode event Agustus 2026) dan konsolidasi `HandcapWaService` vs `WhatsAppNotificationService`. *(`SendWaTool.php` dimigrasikan ke `WhatsAppNotificationService` dan `HandcapWaService.php` dihapus; `EventController.php`, route `/admin/event`, view `dashboard/event.blade.php`, serta link sidebar telah dihapus).*
- [x] Audit duplikasi `app/Mcp/ServerTools/` vs `app/Mcp/Tools/` dan middleware MCP ganda. *(Audit: kedua stack masih aktif di `/mcp/kamerakita` dan `/api/mcp` + `AdminAssistantController`, sehingga ditunda/dipertahankan).*
- **Verifikasi:** `php artisan route:list` normal dan `php artisan test` tetap 100% PASSED.
