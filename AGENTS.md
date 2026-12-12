# AGENTS.md — Panduan & Aturan Engineering `kamerakita.id`

Dokumen ini adalah **aturan wajib** bagi setiap AI *coding agent* yang bekerja di repositori ini. Baca seluruh aturan ini sebelum membaca, mengubah, atau membuat file apa pun.

---

## 1. Konteks Proyek & Lingkungan

* **Stack:** Laravel (PHP), Blade/Tailwind, JavaScript, MySQL/SQLite (testing).
* **Lingkungan:** Pengembangan dilakukan di **Windows (Laragon)**, sedangkan produksi berjalan di **Linux (case-sensitive)**.
* **Prinsip Utama:** Stabilitas produksi, kebersihan kode, dan *single source of truth* selalu lebih penting daripada sekadar "yang penting jalan".

---

## 2. Larangan Keras (Hard Rules)

Pelanggaran terhadap aturan di bawah ini **tidak diperbolehkan** dalam kondisi apa pun:

1. **DILARANG Membuat Skrip Tambalan di Root:**
   * Jangan pernah membuat file seperti `patch_*.py`, `remove_*.py`, `fix_*.php`, `temp.*`, `test.php`, atau `tinker_test.php` untuk memodifikasi kode.
   * Edit file target secara langsung menggunakan *tool* editor.
2. **DILARANG "Bikin Baru, Malas Hapus Lama":**
   * Sebelum membuat Controller, Service, Model, Middleware, atau MCP Tool baru, **cek dulu** apakah fitur serupa sudah ada.
   * Jika memang harus mengganti implementasi lama, wajib sertakan langkah deprecate/hapus kode lama (atau catat di `CLEANUP_PLAN.md`) agar tidak terjadi duplikasi.
3. **DILARANG Menyimpan Data Sensitif atau Template Bisnis di `public/`:**
   * File Excel peserta, laporan, atau template bisnis **wajib** disimpan di `storage/app/` (misal `storage/app/templates/`), bukan di `public/assets/`.
4. **DILARANG Mengubah File di Luar Scope:**
   * Kerjakan hanya apa yang diminta pada sesi saat ini. Jangan melakukan *refactor* acak pada modul lain tanpa izin eksplisit.
5. **DILARANG Menggunakan Wildcard `"*"` di `composer.json`:**
   * Selalu gunakan *version constraint* yang jelas (misal `^12.0`).
   * *Package* khusus pengembangan/debugging (seperti `laravel/telescope`) wajib berada di `require-dev`, bukan `require`.
6. **DILARANG Menjalankan Command Destruktif DB/Git & Menyentuh `.env` Produksi:**
   * Jangan pernah menjalankan `php artisan migrate:fresh`, `php artisan db:wipe`, `git clean -fdx`, atau `git push --force` tanpa izin eksplisit pengguna (karena `git clean -fdx` dan reset DB dapat menghapus data lokal penting, termasuk bukti upload di `storage/app/private/evidences/`).
   * Dilarang membaca, mengubah, atau membocorkan isi `.env` produksi tanpa izin eksplisit.

---

## 3. Standar Backend, API & Database

### A. HTTP Status Code (Wajib Standar)

* **JANGAN PERNAH** mengembalikan HTTP status `200 OK` untuk error.
* Gunakan status standar secara konsisten di seluruh Controller (termasuk endpoint AJAX/JSON):
  * `422 Unprocessable Entity` → Gagal validasi.
  * `413 Content Too Large` → Ukuran file/payload melebihi batas.
  * `403 Forbidden` → Tidak punya hak akses.
  * `404 Not Found` → Resource tidak ditemukan.
  * `500 Internal Server Error` → Error tak terduga di server.

### B. Case-Sensitivity (Windows vs Linux)

* Semua pemanggilan path file, folder, view, dan namespace **harus sama persis besar-kecil hurufnya** dengan nama fisik di disk (contoh: gunakan `assets/`, bukan `Assets/` jika foldernya huruf kecil).

### C. Transaksi Database & Queue

* Operasi kritikal yang menyentuh banyak tabel (Payroll, Invoice, Rekonsiliasi, Upload Bukti) **wajib** dibungkus dalam `DB::transaction()`.
* Jika ada *dispatch* Job atau notifikasi di dalam transaksi, gunakan `->afterCommit()`.

### D. Integritas Skema & Single Source of Truth

* Hindari menambah kolom/tabel baru yang tumpang tindih dengan tabel yang sudah ada (khususnya untuk **Role**, **Payroll/Payment Cycle**, dan **Invoice**).
* Setiap migrasi yang menghapus atau mengubah kolom (misal `dropColumn`) **WAJIB** diikuti pembaruan pada:
  1. Model (`$fillable`, `$casts`, relasi)
  2. `database/factories/*Factory.php`
  3. `database/seeders/*Seeder.php`
  4. Feature/Unit Tests terkait

### E. Otorisasi & Ownership Check (Anti-IDOR)

* Karena struktur peran terbelah antara `users.role` dan `partners.partner_role` (termasuk `business_owner` dan commercial worker), **setiap endpoint wajib** memeriksa role melalui Middleware/Policy **DAN** memverifikasi kepemilikan data (`user_id`, `partner_id`, atau `business_id`).
* Jangan pernah hanya mengandalkan middleware `auth` atau sekadar menyembunyikan tombol di UI.

---

## 4. Standar Repo Hygiene & Git

* Jangan pernah melacak atau menyarankan *commit* untuk:
  * `node_modules/` (termasuk di dalam sub-folder seperti `.agents/mcp-bridge/node_modules/`)
  * Folder cache AI (`graphify-out/`, `.agents/`)
  * File log sementara (`tests_log.txt`, `test_summary.txt`)
* Pastikan tidak ada *hardcode* data event/tanggal basi di dalam Controller produksi.

---

## 5. Alur Kerja Eksekusi AI (Wajib Diikuti)

Setiap kali menerima instruksi tugas:

0. **Peta Awal (Opsional, Jika Tersedia):** Gunakan `graphify-out/graph.json` hanya sebagai peta awal untuk mencari lokasi file agar hemat konteks; **wajib baca file sumber aslinya sebelum mengedit** karena indeks graph bisa basi setelah edit manual atau pindah branch. Pastikan `graphify-out/` tetap di `.gitignore` (hanya hidup di lokal).
1. **Rencanakan Singkat:** Sebutkan file mana saja yang akan diubah sebelum mulai mengedit.
2. **Eksekusi Terfokus:** Lakukan perubahan hanya pada file yang relevan.
3. **Verifikasi Wajib:**
   * Cek sintaks PHP (`php -l <file>`) pada file yang diubah.
   * Jalankan test terkait (`php artisan test --filter=...`) atau full test suite jika menyentuh model/migrasi inti.
   * Jika mengubah route, pastikan `php artisan route:list` berjalan tanpa error.
4. **Laporan Akhir:** Berikan ringkasan singkat berisi daftar file yang diubah, hasil verifikasi/test, dan catatan risiko (jika ada). Jangan lanjut ke tugas/fase berikutnya sebelum disetujui pengguna.
