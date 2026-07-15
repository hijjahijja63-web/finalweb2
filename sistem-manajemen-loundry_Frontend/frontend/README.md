# Frontend - Sistem Manajemen Laundry

Aplikasi frontend untuk Sistem Manajemen Laundry berbasis **Vue.js 3** (Vite), didesain dengan antarmuka yang modern, dinamis, dan premium menggunakan **Tailwind CSS v4** serta modularitas **Pinia** dan **Vue Router**.

## Fitur Utama
1. **Otorisasi Berbasis Peran:** Akses menu yang diproteksi berdasarkan peran user (`admin`, `kasir`, `pelanggan`).
2. **Dashboard Interaktif:** Grafik tren omzet harian/bulanan (Chart.js) dengan filter tanggal terintegrasi.
3. **Pencatatan Transaksi Kasir:** Pencarian pelanggan, kalkulator layanan multi-item, dan modul pencatatan pembayaran DP/Lunas.
4. **Cetak Nota Termal:** Struk thermal print siap cetak yang rapi.
5. **Portal Mandiri Pelanggan:** Pelacakan progres pengerjaan cucian (stepper progress) dan riwayat pembayaran pelanggan via QR Code.
6. **Ekspor Laporan:** Trigger unduhan data laporan keuangan ke Excel & PDF langsung dari backend.
7. **Simulasi Pickup Request:** Pengajuan kurir antar-jemput cucian yang tersimpan secara lokal per pelanggan.

---

## Prasyarat
Pastikan Anda memiliki:
* Node.js (versi 18+)
* NPM

---

## Struktur Folder Project

Seluruh kode frontend dikembangkan di dalam direktori `frontend/src/`:
* `components/layout/` - Wrapper tata letak (Dashboard admin/kasir & Portal Pelanggan).
* `components/ui/` - Komponen UI reusable (`DataTable`, `BaseModal`, `BaseToast`, `BaseButton`, `FormInput`, `StatusBadge`).
* `services/` - Modul komunikasi Axios API terisolasi.
* `stores/` - State management Pinia (`auth`, `toast`).
* `views/` - Halaman tampilan modular per peran.

---

## Variabel Lingkungan (Environment Variables)

Salin `.env.example` ke `.env` pada folder root `frontend/` dan sesuaikan nilainya:

```bash
# URL dasar endpoint API backend Laravel
VITE_API_BASE_URL=http://127.0.0.1:8000/api
```

---

## Panduan Menjalankan Proyek

### 1. Masuk ke direktori frontend
```bash
cd frontend
```

### 2. Instalasi dependensi
```bash
npm install
```

### 3. Jalankan server lokal (Vite)
```bash
npm run dev
```
Aplikasi akan berjalan pada alamat default: [http://localhost:5173](http://localhost:5173).

---

## Kredensial Uji Coba (Demo Accounts)

Tersedia akun contoh berikut untuk peninjauan fitur:
* **Peran Admin (Pemilik):** `admin@laundry.com` (password: `password`)
* **Peran Kasir (Staf):** `kasir@laundry.com` (password: `password`)
* **Peran Pelanggan (Client):** `pelanggan@laundry.com` (password: `password`)
