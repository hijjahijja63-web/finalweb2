# Dokumen Serah Terima Backend → Frontend
## Sistem Manajemen Laundry

Dokumen ini berisi semua yang dibutuhkan partner frontend untuk mulai kerja, sinkron dengan backend yang sudah selesai (Fase 1–5).

---

## 1. Info Koneksi API

| Item | Nilai |
|---|---|
| Base URL (local) | `http://127.0.0.1:8000/api` |
| Autentikasi | Bearer Token (Laravel Sanctum) |
| Header wajib | `Authorization: Bearer {token}`, `Accept: application/json` |
| Format response sukses | `{ "success": true, "message": "...", "data": {...} }` |
| Format response gagal | `{ "success": false, "message": "...", "errors": {...} }` |

> Catatan: base URL akan berubah kalau sudah deploy ke server — update ini begitu sudah ada domain/hosting.

---

## 2. File yang Harus Diberikan ke Frontend

Kirim 3 file ini ke partner kamu (via Git repo, WhatsApp, atau folder bersama):

- [ ] `API_DOCUMENTATION.md` — daftar lengkap semua endpoint + contoh request/response
- [ ] `Laundry_Management_API.postman_collection.json` — import ke Postman supaya frontend bisa coba tiap endpoint tanpa nunggu backend jalan terus
- [ ] Dokumen ini (checklist serah terima)

---

## 3. Ringkasan Modul yang Sudah Siap

| Fase | Modul | Status |
|---|---|---|
| 1 | Auth (register, login, logout, me) + role (admin/kasir/pelanggan) | ✅ Selesai |
| 2 | Master Data: Layanan, Stok Bahan, Pengaturan | ✅ Selesai |
| 3 | Transaksi/Order + Pembayaran | ✅ Selesai |
| 4 | Notifikasi status + Reminder + QR Code tracking | ✅ Selesai |
| 5 | Laporan pendapatan, layanan terlaris, dashboard, export PDF/Excel | ✅ Selesai |

Semua endpoint dari fase di atas sudah ada di Postman collection dan terdokumentasi.

---

## 4. Hal Penting yang Perlu Frontend Tahu

- **Role login menentukan akses halaman.** Ada 3 role: `admin`, `kasir`, `pelanggan`. Endpoint tertentu diproteksi middleware role — kalau frontend akses endpoint yang salah role, akan dapat response 403.
- **Invoice code di-generate otomatis backend** (format `INV-YYYYMMDD-0001`) — frontend tidak perlu generate sendiri, cukup kirim data order, invoice code akan muncul di response.
- **Enum status order:** `diterima`, `diproses`, `selesai`, `diambil`, `dibatalkan` — pakai persis nilai ini untuk update status, jangan improvisasi nilai lain.
- **Enum status pembayaran:** `lunas`, `dp`, `belum_bayar`.
- **Notifikasi WhatsApp/Email masih dummy (log saja)** — belum terhubung ke API asli, jadi jangan kaget kalau pesan tidak benar-benar terkirim ke HP. Ini tidak menghambat kerja frontend karena struktur responsnya tetap sama.
- **Export laporan** (PDF/Excel) berupa endpoint yang langsung trigger download file — frontend tinggal arahkan browser/axios untuk handle response sebagai blob/file, bukan JSON biasa.
- **Semua tanggal** dikembalikan dalam format ISO 8601 (`2026-07-05T10:00:00.000000Z`) — format ulang di sisi frontend sesuai kebutuhan tampilan.

---

## 5. Alur Testing yang Disarankan untuk Frontend

1. Import Postman collection dulu, coba semua endpoint auth manual, pastikan paham cara dapat & pakai token
2. Baru mulai integrasi FE Fase 1 (login/register) mengikuti prompt frontend yang sudah disiapkan
3. Kalau backend perlu tambahan endpoint atau field yang belum ada, komunikasikan dulu sebelum bikin workaround di frontend

---

## 6. Kontak/Sinkronisasi

- Kalau ada perubahan struktur data di backend (nambah kolom, ubah nama field, dll), backend WAJIB update `API_DOCUMENTATION.md` dan Postman collection, lalu kabari frontend — supaya tidak ada yang kerja berdasarkan dokumentasi basi.
- Disarankan sinkronisasi singkat tiap ada perubahan besar, bukan cuma di akhir fase.
