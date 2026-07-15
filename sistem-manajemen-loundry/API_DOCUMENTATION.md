# Dokumentasi API - Sistem Manajemen Laundry

Dokumentasi ini mencakup seluruh daftar endpoint, format request, serta contoh response untuk mempermudah integrasi oleh tim frontend.

## Format Response Konsisten

### Response Sukses (200 / 201)
```json
{
  "success": true,
  "message": "Pesan sukses di sini.",
  "data": {
    ...
  }
}
```

### Response Gagal (4xx / 5xx)
```json
{
  "success": false,
  "message": "Pesan error di sini.",
  "errors": {
    "field_name": [
      "Detail deskripsi error."
    ]
  }
}
```

---

## FASE 1 — FONDASI (Autentikasi & Otorisasi)

### 1. Registrasi User Baru
Digunakan untuk mendaftarkan user baru (default role: `pelanggan`).

* **URL:** `/api/register`
* **Method:** `POST`
* **Headers:**
  * `Accept: application/json`
  * `Content-Type: application/json`
* **Request Body:**
  ```json
  {
    "name": "Budi Santoso",
    "email": "budi@laundry.com",
    "password": "password",
    "password_confirmation": "password",
    "role": "pelanggan"
  }
  ```
  *(Catatan: Kolom `role` bersifat opsional dan akan bernilai `pelanggan` jika dikosongkan. Hanya dapat diisi `admin`, `kasir`, atau `pelanggan`)*

* **Response (201 Created):**
  ```json
  {
    "success": true,
    "message": "Registrasi berhasil.",
    "data": {
      "token": "1|laravel_sanctum_token_string_here...",
      "user": {
        "id": 6,
        "name": "Budi Santoso",
        "email": "budi@laundry.com",
        "role": "pelanggan",
        "created_at": "2026-07-05T14:55:00+00:00",
        "updated_at": "2026-07-05T14:55:00+00:00"
      }
    }
  }
  ```

---

### 2. Login User
Digunakan untuk mendapatkan token autentikasi berbasis Sanctum.

* **URL:** `/api/login`
* **Method:** `POST`
* **Headers:**
  * `Accept: application/json`
  * `Content-Type: application/json`
* **Request Body:**
  ```json
  {
    "email": "admin@laundry.com",
    "password": "password"
  }
  ```
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Login berhasil.",
    "data": {
      "token": "2|laravel_sanctum_token_string_here...",
      "user": {
        "id": 1,
        "name": "Admin Laundry",
        "email": "admin@laundry.com",
        "role": "admin",
        "created_at": "2026-07-05T14:55:00+00:00",
        "updated_at": "2026-07-05T14:55:00+00:00"
      }
    }
  }
  ```
* **Response Error (422 Unprocessable Entity - Kredensial Salah):**
  ```json
  {
    "success": false,
    "message": "Kredensial login salah.",
    "errors": {
      "email": [
        "Email atau password salah."
      ]
    }
  }
  ```

---

### 3. Logout User
Digunakan untuk menghapus token aktif user yang sedang login.

* **URL:** `/api/logout`
* **Method:** `POST`
* **Headers:**
  * `Accept: application/json`
  * `Authorization: Bearer <token_akses_anda>`
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Logout berhasil.",
    "data": {}
  }
  ```

---

### 4. Profil User Saat Ini (Me)
Mengembalikan data profil user yang sedang login.

* **URL:** `/api/me`
* **Method:** `GET`
* **Headers:**
  * `Accept: application/json`
  * `Authorization: Bearer <token_akses_anda>`
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Data user berhasil diambil.",
    "data": {
      "id": 1,
      "name": "Admin Laundry",
      "email": "admin@laundry.com",
      "role": "admin",
      "created_at": "2026-07-05T14:55:00+00:00",
      "updated_at": "2026-07-05T14:55:00+00:00"
    }
  }
  ```

---

### 5. List Pelanggan Terdaftar
Mengambil daftar seluruh pelanggan terdaftar (role: `pelanggan`) yang diurutkan secara alfabetis.
*(Akses: Admin, Kasir)*

* **URL:** `/api/customers`
* **Method:** `GET`
* **Headers:**
  * `Accept: application/json`
  * `Authorization: Bearer <token_akses_anda>`
* **Query Parameters:**
  * `search` (string, optional): Cari berdasarkan nama atau email pelanggan.
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Daftar pelanggan berhasil diambil.",
    "data": [
      {
        "id": 4,
        "name": "Budi Santoso",
        "email": "budi@laundry.com",
        "role": "pelanggan",
        "created_at": "2026-07-05T14:55:00+00:00",
        "updated_at": "2026-07-05T14:55:00+00:00"
      },
      {
        "id": 5,
        "name": "Joko Widodo",
        "email": "joko@laundry.com",
        "role": "pelanggan",
        "created_at": "2026-07-05T14:55:00+00:00",
        "updated_at": "2026-07-05T14:55:00+00:00"
      },
      {
        "id": 3,
        "name": "Pelanggan Laundry",
        "email": "pelanggan@laundry.com",
        "role": "pelanggan",
        "created_at": "2026-07-05T14:55:00+00:00",
        "updated_at": "2026-07-05T14:55:00+00:00"
      },
      {
        "id": 6,
        "name": "Siti Aminah",
        "email": "siti@laundry.com",
        "role": "pelanggan",
        "created_at": "2026-07-05T14:55:00+00:00",
        "updated_at": "2026-07-05T14:55:00+00:00"
      }
    ]
  }
  ```

---

### 6. List User (dengan Filter Role & Kontrol Pagination)
Mengambil daftar user dengan dukungan filter berdasarkan role dan mode tanpa pagination (berguna untuk dropdown di form transaksi dan halaman Manajemen User).
*(Akses: Admin, Kasir)*

* **URL:** `/api/users`
* **Method:** `GET`
* **Headers:**
  * `Accept: application/json`
  * `Authorization: Bearer <token_akses_anda>`
* **Query Parameters:**
  * `role` (string, optional): Filter berdasarkan role. Nilai valid: `admin`, `kasir`, `pelanggan`. Jika tidak diisi, kembalikan semua user.
  * `paginate` (string, optional, default: `true`): Set ke `false` untuk mengembalikan **semua data** tanpa pagination (array langsung di field `data`). Jika `true` atau tidak diisi, gunakan pagination.
  * `search` (string, optional): Cari berdasarkan nama atau email.
  * `per_page` (integer, optional, default: 15): Jumlah item per halaman (hanya berlaku saat `paginate=true`).

#### Contoh 1 — Tanpa Pagination (paginate=false)
`GET /api/users?role=pelanggan&paginate=false`

* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Daftar user berhasil diambil.",
    "data": [
      {
        "id": 4,
        "name": "Budi Santoso",
        "email": "budi@laundry.com",
        "role": "pelanggan",
        "created_at": "2026-07-05T14:55:00+00:00",
        "updated_at": "2026-07-05T14:55:00+00:00"
      },
      {
        "id": 5,
        "name": "Joko Widodo",
        "email": "joko@laundry.com",
        "role": "pelanggan",
        "created_at": "2026-07-05T14:55:00+00:00",
        "updated_at": "2026-07-05T14:55:00+00:00"
      },
      {
        "id": 3,
        "name": "Pelanggan Laundry",
        "email": "pelanggan@laundry.com",
        "role": "pelanggan",
        "created_at": "2026-07-05T14:55:00+00:00",
        "updated_at": "2026-07-05T14:55:00+00:00"
      },
      {
        "id": 6,
        "name": "Siti Aminah",
        "email": "siti@laundry.com",
        "role": "pelanggan",
        "created_at": "2026-07-05T14:55:00+00:00",
        "updated_at": "2026-07-05T14:55:00+00:00"
      }
    ]
  }
  ```

#### Contoh 2 — Dengan Pagination (paginate=true / default)
`GET /api/users?role=pelanggan&paginate=true&per_page=10`

* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Daftar user berhasil diambil.",
    "data": [
      {
        "id": 4,
        "name": "Budi Santoso",
        "email": "budi@laundry.com",
        "role": "pelanggan",
        "created_at": "2026-07-05T14:55:00+00:00",
        "updated_at": "2026-07-05T14:55:00+00:00"
      }
    ],
    "meta": {
      "current_page": 1,
      "last_page": 1,
      "per_page": 10,
      "total": 4
    }
  }
  ```

#### Contoh 3 — Semua User (tanpa filter role)
`GET /api/users?paginate=false`

* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Daftar user berhasil diambil.",
    "data": [
      {
        "id": 1,
        "name": "Admin Laundry",
        "email": "admin@laundry.com",
        "role": "admin",
        "created_at": "2026-07-05T14:55:00+00:00",
        "updated_at": "2026-07-05T14:55:00+00:00"
      },
      {
        "id": 2,
        "name": "Kasir Laundry",
        "email": "kasir@laundry.com",
        "role": "kasir",
        "created_at": "2026-07-05T14:55:00+00:00",
        "updated_at": "2026-07-05T14:55:00+00:00"
      },
      {
        "id": 3,
        "name": "Pelanggan Laundry",
        "email": "pelanggan@laundry.com",
        "role": "pelanggan",
        "created_at": "2026-07-05T14:55:00+00:00",
        "updated_at": "2026-07-05T14:55:00+00:00"
      }
    ]
  }
  ```

> **Catatan:** Kolom `phone` tidak tersedia di tabel `users` saat ini. Jika diperlukan, tambahkan migrasi untuk kolom tersebut.

---

## FASE 2 — MASTER DATA (Layanan, Stok Bahan & Pengaturan)

### 1. List Layanan (`GET /api/services`)
Mengambil daftar jenis layanan laundry dengan pencarian dan pagination.
* **URL:** `/api/services`
* **Method:** `GET`
* **Query Parameters:**
  - `search` (string, optional): Cari nama layanan.
  - `per_page` (integer, optional, default: 10): Jumlah item per halaman.
  - `paginate` (string, optional, default: 'true'): Set ke `'false'` untuk mengambil semua layanan tanpa pagination (berguna untuk dropdown di form order).
* **Response (200 OK - Paginated):**
  ```json
  {
    "success": true,
    "message": "Daftar layanan berhasil diambil.",
    "data": [
      {
        "id": 1,
        "name": "Cuci Komplit (Cuci + Setrika)",
        "unit": "kg",
        "price": 8000.0,
        "duration_hours": 24,
        "created_at": "2026-07-05T15:06:00+00:00",
        "updated_at": "2026-07-05T15:06:00+00:00"
      }
    ],
    "meta": {
      "current_page": 1,
      "last_page": 1,
      "per_page": 10,
      "total": 5
    }
  }
  ```

### 2. Tambah Layanan (`POST /api/services`)
*(Akses: Admin, Kasir)*
* **URL:** `/api/services`
* **Method:** `POST`
* **Headers:** `Authorization: Bearer <token>`
* **Request Body:**
  ```json
  {
    "name": "Cuci Karpet",
    "unit": "item",
    "price": 15000,
    "duration_hours": 72
  }
  ```
* **Response (201 Created):**
  ```json
  {
    "success": true,
    "message": "Layanan berhasil ditambahkan.",
    "data": {
      "id": 6,
      "name": "Cuci Karpet",
      "unit": "item",
      "price": 15000.0,
      "duration_hours": 72,
      "created_at": "2026-07-05T15:06:00+00:00",
      "updated_at": "2026-07-05T15:06:00+00:00"
    }
  }
  ```

### 3. Detail Layanan (`GET /api/services/{id}`)
* **URL:** `/api/services/{id}`
* **Method:** `GET`
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Detail layanan berhasil diambil.",
    "data": {
      "id": 1,
      "name": "Cuci Komplit (Cuci + Setrika)",
      "unit": "kg",
      "price": 8000.0,
      "duration_hours": 24
    }
  }
  ```

### 4. Update Layanan (`PUT /api/services/{id}`)
*(Akses: Admin, Kasir)*
* **URL:** `/api/services/{id}`
* **Method:** `PUT`
* **Headers:** `Authorization: Bearer <token>`
* **Request Body:**
  ```json
  {
    "name": "Cuci Komplit Express",
    "unit": "kg",
    "price": 12000,
    "duration_hours": 6
  }
  ```
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Layanan berhasil diperbarui.",
    "data": {
      "id": 1,
      "name": "Cuci Komplit Express",
      "unit": "kg",
      "price": 12000.0,
      "duration_hours": 6
    }
  }
  ```

### 5. Hapus Layanan (`DELETE /api/services/{id}`)
*(Akses: Admin, Kasir)*
* **URL:** `/api/services/{id}`
* **Method:** `DELETE`
* **Headers:** `Authorization: Bearer <token>`
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Layanan berhasil dihapus.",
    "data": {}
  }
  ```

---

### 6. List Stok Bahan (`GET /api/stock`)
Mengambil daftar stok bahan laundry.
*(Akses: Admin, Kasir)*
* **URL:** `/api/stock`
* **Method:** `GET`
* **Query Parameters:** `search`, `per_page`, `paginate`
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Daftar stok bahan berhasil diambil.",
    "data": [
      {
        "id": 1,
        "name": "Detergen Cair",
        "unit": "liter",
        "stock": 50.0,
        "min_stock": 10.0,
        "is_low": false
      }
    ],
    "meta": {
      "current_page": 1,
      "last_page": 1,
      "per_page": 10,
      "total": 5
    }
  }
  ```

### 7. Tambah Stok Bahan Baru (`POST /api/stock`)
Mendaftarkan bahan baru ke inventaris.
*(Akses: Admin)*
* **URL:** `/api/stock`
* **Method:** `POST`
* **Request Body:**
  ```json
  {
    "name": "Pewangi Sakura",
    "unit": "liter",
    "stock": 10,
    "min_stock": 2
  }
  ```
* **Response (201 Created):**
  ```json
  {
    "success": true,
    "message": "Stok bahan berhasil ditambahkan.",
    "data": {
      "id": 6,
      "name": "Pewangi Sakura",
      "unit": "liter",
      "stock": 10.0,
      "min_stock": 2.0,
      "is_low": false
    }
  }
  ```

### 8. Update Metadata Stok Bahan (`PUT /api/stock/{id}`)
Mengubah nama/satuan/limit minimum stok.
*(Akses: Admin)*
* **URL:** `/api/stock/{id}`
* **Method:** `PUT`
* **Request Body:**
  ```json
  {
    "name": "Detergen Cair Premium",
    "unit": "liter",
    "min_stock": 15
  }
  ```
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Stok bahan berhasil diperbarui.",
    "data": {
      "id": 1,
      "name": "Detergen Cair Premium",
      "unit": "liter",
      "stock": 50.0,
      "min_stock": 15.0,
      "is_low": false
    }
  }
  ```

### 9. Hapus Stok Bahan (`DELETE /api/stock/{id}`)
*(Akses: Admin)*
* **URL:** `/api/stock/{id}`
* **Method:** `DELETE`
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Stok bahan berhasil dihapus.",
    "data": {}
  }
  ```

### 10. Penyesuaian Stok (Tambah / Kurangi) (`POST /api/stock/{id}/adjust`)
Menambah (`in`) atau mengurangi (`out`) jumlah fisik stok bahan, serta merekam ke histori pergerakan stok.
*(Akses: Admin)*
* **URL:** `/api/stock/{id}/adjust`
* **Method:** `POST`
* **Request Body:**
  ```json
  {
    "quantity": 10,
    "type": "out",
    "description": "Penggunaan detergen untuk cuci harian"
  }
  ```
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Penyesuaian stok berhasil disimpan.",
    "data": {
      "id": 1,
      "name": "Detergen Cair Premium",
      "unit": "liter",
      "stock": 40.0,
      "min_stock": 15.0,
      "is_low": false
    }
  }
  ```

### 11. List Stok Menipis (`GET /api/stock/low`)
Mendapatkan semua item yang stoknya kurang dari atau sama dengan `min_stock`.
*(Akses: Admin, Kasir)*
* **URL:** `/api/stock/low`
* **Method:** `GET`
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Daftar stok bahan menipis berhasil diambil.",
    "data": [
      {
        "id": 3,
        "name": "Plastik Packing 5kg",
        "unit": "pcs",
        "stock": 8.0,
        "min_stock": 10.0,
        "is_low": true
      }
    ]
  }
  ```

### 12. Histori Pergerakan Stok (`GET /api/stock/{id}/movements`)
Melihat histori masuk/keluar untuk bahan tertentu (paginated).
*(Akses: Admin, Kasir)*
* **URL:** `/api/stock/{id}/movements`
* **Method:** `GET`
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Histori pergerakan stok berhasil diambil.",
    "data": [
      {
        "id": 4,
        "stock_item_id": 3,
        "stock_item_name": "Plastik Packing 5kg",
        "type": "out",
        "quantity": 2.0,
        "description": "Digunakan untuk packing order INV-001",
        "created_at": "2026-07-05T15:06:00+00:00"
      }
    ],
    "meta": {
      "current_page": 1,
      "last_page": 1,
      "per_page": 10,
      "total": 2
    }
  }
  ```

---

### 13. Get Pengaturan Laundry (`GET /api/settings`)
Mengambil objek key-value seluruh pengaturan laundry.
* **URL:** `/api/settings`
* **Method:** `GET`
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Pengaturan laundry berhasil diambil.",
    "data": {
      "laundry_name": "Antigravity Premium Laundry",
      "laundry_address": "Jl. Pahlawan No. 45, Kota Bandung",
      "laundry_phone": "081234567890",
      "notification_template": "Halo {name}, orderan Anda {invoice} statusnya saat ini: {status}. Terima kasih telah mempercayai kami!"
    }
  }
  ```

### 14. Update Pengaturan Laundry (`PUT /api/settings`)
Memperbarui seluruh pengaturan laundry sekaligus.
*(Akses: Admin)*
* **URL:** `/api/settings`
* **Method:** `PUT`
* **Request Body:**
  ```json
  {
    "laundry_name": "Antigravity Premium Laundry Baru",
    "laundry_address": "Jl. Baru No. 123",
    "laundry_phone": "08987654321",
    "notification_template": "Halo {name}, status orderan {invoice} adalah {status}."
  }
  ```
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Pengaturan laundry berhasil diperbarui.",
    "data": {
      "laundry_name": "Antigravity Premium Laundry Baru",
      "laundry_address": "Jl. Baru No. 123",
      "laundry_phone": "08987654321",
      "notification_template": "Halo {name}, status orderan {invoice} adalah {status}."
    }
  }
  ```

---

## FASE 3 — TRANSAKSI & PEMBAYARAN

### 1. Buat Order Transaksi Baru (`POST /api/orders`)
*(Akses: Admin, Kasir)*
* **URL:** `/api/orders`
* **Method:** `POST`
* **Headers:** `Authorization: Bearer <token>`
* **Request Body:**
  ```json
  {
    "customer_id": 3,
    "notes": "Cuci bersih wangi, jangan digabung",
    "items": [
      {
        "service_id": 1,
        "quantity": 3.5
      },
      {
        "service_id": 4,
        "quantity": 1
      }
    ]
  }
  ```
* **Response (201 Created):**
  ```json
  {
    "success": true,
    "message": "Order berhasil dibuat.",
    "data": {
      "id": 16,
      "invoice_code": "INV-20260705-0016",
      "customer": {
        "id": 3,
        "name": "Budi Santoso",
        "email": "budi@laundry.com",
        "role": "pelanggan"
      },
      "cashier": {
        "id": 2,
        "name": "Kasir Laundry",
        "email": "kasir@laundry.com",
        "role": "kasir"
      },
      "status": "diterima",
      "total_price": 53000.0,
      "notes": "Cuci bersih wangi, jangan digabung",
      "finished_at": null,
      "created_at": "2026-07-05T15:12:00+00:00",
      "updated_at": "2026-07-05T15:12:00+00:00",
      "items": [
        {
          "id": 19,
          "service_id": 1,
          "service_name": "Cuci Komplit (Cuci + Setrika)",
          "unit": "kg",
          "quantity": 3.5,
          "price": 8000.0,
          "subtotal": 28000.0
        },
        {
          "id": 20,
          "service_id": 4,
          "service_name": "Cuci Bed Cover",
          "unit": "item",
          "quantity": 1.0,
          "price": 25000.0,
          "subtotal": 25000.0
        }
      ],
      "payments": [],
      "payment_summary": {
        "status": "belum_bayar",
        "amount_paid": 0.0,
        "remaining_balance": 53000.0
      }
    }
  }
  ```

### 2. List Transaksi Order (`GET /api/orders`)
*(Akses: Admin, Kasir, Pelanggan)*
* **URL:** `/api/orders`
* **Method:** `GET`
* **Query Parameters:**
  - `status` (string, optional: `diterima`, `diproses`, `selesai`, `diambil`, `dibatalkan`)
  - `customer_id` (integer, optional)
  - `date_from` (string, optional: `YYYY-MM-DD`)
  - `date_to` (string, optional: `YYYY-MM-DD`)
  - `search` (string, optional: cari kode invoice / nama pelanggan)
  - `per_page` (integer, optional)
  *(Catatan: Pelanggan hanya akan melihat order miliknya sendiri saja secara otomatis)*
* **Response (200 OK):**
  *(Sama seperti format List berhalaman lainnya dengan meta)*

### 3. Detail Transaksi (`GET /api/orders/{id}`)
*(Akses: Admin, Kasir, Pelanggan)*
* **URL:** `/api/orders/{id}`
* **Method:** `GET`
  *(Catatan: Pelanggan hanya bisa melihat detail order miliknya)*
* **Response (200 OK):**
  *(Sama seperti data detail order single)*

### 4. Update Status Order (`PATCH /api/orders/{id}/status`)
*(Akses: Admin, Kasir)*
* **URL:** `/api/orders/{id}/status`
* **Method:** `PATCH`
* **Request Body:**
  ```json
  {
    "status": "diproses"
  }
  ```
* **Response (200 OK):**
  *(Mengembalikan objek order terupdate)*

### 5. Input Pembayaran Baru (`POST /api/payments`)
*(Akses: Admin, Kasir)*
* **URL:** `/api/payments`
* **Method:** `POST`
* **Request Body:**
  ```json
  {
    "order_id": 1,
    "payment_method": "tunai",
    "amount_paid": 20000
  }
  ```
* **Response (201 Created):**
  ```json
  {
    "success": true,
    "message": "Pembayaran berhasil disimpan.",
    "data": {
      "id": 6,
      "order_id": 1,
      "invoice_code": "INV-20260705-0001",
      "payment_method": "tunai",
      "payment_status": "dp",
      "amount_paid": 20000.0,
      "remaining_balance": 23000.0,
      "created_at": "2026-07-05T15:12:00+00:00"
    }
  }
  ```

### 6. Riwayat Pembayaran per Order (`GET /api/payments/history/{order_id}`)
*(Akses: Admin, Kasir, Pelanggan)*
* **URL:** `/api/payments/history/{order_id}`
* **Method:** `GET`
  *(Catatan: Pelanggan hanya bisa melihat riwayat pembayaran order miliknya)*
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Riwayat pembayaran berhasil diambil.",
    "data": [
      {
        "id": 6,
        "order_id": 1,
        "invoice_code": "INV-20260705-0001",
        "payment_method": "tunai",
        "payment_status": "dp",
        "amount_paid": 20000.0,
        "remaining_balance": 23000.0,
        "created_at": "2026-07-05T15:12:00+00:00"
      }
    ]
  }
  ```

---

## FASE 4 — NOTIFIKASI & TRACKING

### 1. Generate QR Code Order (`GET /api/orders/{id}/qrcode`)
Mendapatkan gambar QR Code berformat SVG berisi kode invoice order untuk dicetak atau digunakan untuk tracking.
* **URL:** `/api/orders/{id}/qrcode`
* **Method:** `GET`
* **Headers:** `Authorization: Bearer <token>`
* **Response (200 OK):**
  Mengembalikan respon dengan `Content-Type: image/svg+xml` berupa gambar SVG QR Code secara langsung. Dapat dimasukkan ke dalam elemen HTML:
  ```html
  <img src="http://localhost:8000/api/orders/1/qrcode" alt="Order QR Code" />
  ```

---

## FASE 5 — LAPORAN & DASHBOARD

### 1. Ringkasan Statistik Dashboard (`GET /api/dashboard/summary`)
*(Akses: Admin, Kasir)*
* **URL:** `/api/dashboard/summary`
* **Method:** `GET`
* **Headers:** `Authorization: Bearer <token>`
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Ringkasan dashboard berhasil diambil.",
    "data": {
      "total_orders_today": 5,
      "revenue_today": 125000.0,
      "pending_orders": 8
    }
  }
  ```

### 2. Layanan Terlaris (`GET /api/dashboard/top-services`)
*(Akses: Admin, Kasir)*
* **URL:** `/api/dashboard/top-services`
* **Method:** `GET`
* **Headers:** `Authorization: Bearer <token>`
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Daftar layanan terlaris berhasil diambil.",
    "data": [
      {
        "service_id": 1,
        "service_name": "Cuci Komplit (Cuci + Setrika)",
        "unit": "kg",
        "total_quantity": 24.5,
        "order_count": 8
      },
      {
        "service_id": 4,
        "service_name": "Cuci Bed Cover",
        "unit": "item",
        "total_quantity": 3.0,
        "order_count": 3
      }
    ]
  }
  ```

### 3. Laporan Pendapatan (`GET /api/reports/revenue`)
*(Akses: Admin, Kasir)*
* **URL:** `/api/reports/revenue`
* **Method:** `GET`
* **Query Parameters:**
  - `date_from` (string, optional: `YYYY-MM-DD`, default: 30 hari yang lalu)
  - `date_to` (string, optional: `YYYY-MM-DD`, default: hari ini)
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Laporan pendapatan berhasil dibuat.",
    "data": {
      "date_from": "2026-06-05",
      "date_to": "2026-07-05",
      "report_data": [
        {
          "date": "2026-07-01",
          "total_orders": 2,
          "revenue": 50000.0
        },
        {
          "date": "2026-07-02",
          "total_orders": 1,
          "revenue": 20000.0
        }
      ],
      "summary": {
        "total_revenue": 70000.0,
        "total_orders": 3
      }
    }
  }
  ```

### 4. Ekspor Laporan Pendapatan ke Excel (`GET /api/reports/revenue/export-excel`)
*(Akses: Admin, Kasir)*
* **URL:** `/api/reports/revenue/export-excel`
* **Method:** `GET`
* **Query Parameters:**
  - `date_from` (string, optional)
  - `date_to` (string, optional)
* **Response (200 OK):**
  Mengunduh file Excel secara langsung (Content-Type: `application/vnd.openxmlformats-officedocument.spreadsheetml.sheet`).

### 5. Ekspor Laporan Pendapatan ke PDF (`GET /api/reports/revenue/export-pdf`)
*(Akses: Admin, Kasir)*
* **URL:** `/api/reports/revenue/export-pdf`
* **Method:** `GET`
* **Query Parameters:**
  - `date_from` (string, optional)
  - `date_to` (string, optional)
* **Response (200 OK):**
  Mengunduh file PDF secara langsung (Content-Type: `application/pdf`).
