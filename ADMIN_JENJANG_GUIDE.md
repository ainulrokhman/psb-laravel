# 📚 Panduan Admin Jenjang

## 📋 Daftar Isi

1. [Pendahuluan](#pendahuluan)
2. [Instalasi & Setup](#instalasi--setup)
3. [Cara Menggunakan](#cara-menggunakan)
4. [Fitur yang Tersedia](#fitur-yang-tersedia)
5. [Struktur Teknis](#struktur-teknis)
6. [FAQ](#faq)

---

## 📖 Pendahuluan

**Admin Jenjang** adalah fitur baru yang memungkinkan pembuatan admin dengan akses terbatas hanya pada **satu jenjang tertentu** (misalnya: Admin TK, Admin SD, Admin SMP, Admin SMA).

### ✨ Keuntungan

-   ✅ **Pemisahan Tanggung Jawab**: Setiap jenjang memiliki admin sendiri
-   ✅ **Keamanan Data**: Admin hanya bisa akses data jenjang mereka
-   ✅ **Efisiensi**: Admin fokus pada jenjang yang di-assign
-   ✅ **Otomatis Filter**: Semua data otomatis ter-filter berdasarkan jenjang

---

## 🚀 Instalasi & Setup

### 1️⃣ Jalankan Migration

```bash
php artisan migrate
```

Migration akan menambahkan field `assigned_jenjang_id` ke tabel `users`.

### 2️⃣ Verifikasi Migration Berhasil

Cek tabel `users` di database, pastikan ada kolom baru:

-   `assigned_jenjang_id` (nullable, foreign key ke `jenjangs`)

### 3️⃣ Selesai! ✅

Tidak ada konfigurasi tambahan yang diperlukan.

---

## 📖 Cara Menggunakan

### 1. Membuat Admin Jenjang Baru

1. Login sebagai **Super Admin** (Administrator tanpa assigned_jenjang_id)
2. Buka **Manajemen User** (`/admin/user-management`)
3. Klik tombol **"Tambah User Baru"**
4. Isi form:
    - **Nama Lengkap**: Nama admin jenjang
    - **No. Telepon**: Nomor HP admin
    - **Email**: Email admin
    - **Role**: Pilih **"Administrator"**
    - **PIN**: Password untuk login
    - **Assigned Jenjang**: **Pilih jenjang yang ingin di-assign** (contoh: TK, SD, SMP, SMA)
5. Klik **"Simpan"**

### 2. Login sebagai Admin Jenjang

1. Admin jenjang login menggunakan nomor HP dan PIN
2. Setelah login, admin akan diarahkan ke **Dashboard Admin Jenjang** (`/admin-jenjang/dashboard`)
3. Dashboard menampilkan statistik **hanya untuk jenjang yang di-assign**

### 3. Navigasi Menu Admin Jenjang

Admin jenjang memiliki akses ke menu berikut:

#### ✅ **Manajemen Data**

-   **Data Santri**: Lihat, edit, export santri (hanya jenjang yang di-assign)
-   **Data Wali**: Lihat data wali santri (otomatis ter-filter)

#### ✅ **Form & Survey**

-   **Form Kesiapan Orang Tua**: Review dan update status form
-   **Survey**: Lihat hasil survey santri
-   **Medical Check Up**: Lihat data MCU santri

#### ✅ **Pengaturan**

-   **Biaya & Keuangan**:
    -   Manajemen Tagihan (READ, UPDATE STATUS)
    -   Daftar Ulang (READ, UPDATE)
-   **Ujian & Tryout**:
    -   Tryout (FULL ACCESS)
    -   Soal Ujian (FULL ACCESS)
-   **Konfigurasi Biodata** (READ ONLY)
-   **Tanya Jawab** (FULL ACCESS)

#### ❌ **Menu yang TIDAK Tersedia**

-   Manajemen User (Administrator/Staff)
-   Master Data (Jenjang, Kategori)
-   Item Biaya & Kelompok Biaya (Global)
-   Sistem Referral (Global)
-   Pengaturan Sistem (Global)

---

## 🎯 Fitur yang Tersedia

### 1. Dashboard Admin Jenjang

**URL**: `/admin-jenjang/dashboard`

**Menampilkan**:

-   📊 **Total Santri** (hanya jenjang yang di-assign)
-   💰 **Pembayaran Lunas** (jumlah santri yang sudah bayar)
-   💵 **Total Pendapatan** (total uang terkumpul dari formulir)
-   📝 **Progress Biodata** (persentase kelengkapan biodata)
-   📈 **Grafik Santri per Jenis Kelamin**
-   📉 **Grafik Status Pembayaran**
-   📅 **Grafik Pendaftaran 6 Bulan Terakhir**
-   📋 **Tabel Santri Terbaru** (10 terakhir)

### 2. Auto-Filter Data

**Semua query otomatis ter-filter** berdasarkan jenjang yang di-assign:

-   Query santri: `WHERE jenjang_id = ?`
-   Query wali: `WHERE user.jenjang_id = ?` (via relasi)
-   Query tagihan: `WHERE user.jenjang_id = ?`
-   Query form: `WHERE user.jenjang_id = ?`

### 3. Sidebar Khusus

Admin jenjang memiliki sidebar berbeda yang menampilkan:

-   **Badge jenjang** di atas menu
-   **Menu yang relevan** saja (tidak ada menu global)

---

## 🛠️ Struktur Teknis

### File yang Dibuat/Diupdate

#### 1. **Migration**

```
database/migrations/2025_11_25_090925_add_assigned_jenjang_id_to_users_table.php
```

-   Menambahkan field `assigned_jenjang_id` ke tabel `users`

#### 2. **Middleware**

```
app/Http/Middleware/AdminJenjangMiddleware.php
```

-   Mendeteksi admin jenjang
-   Set `admin_jenjang_id` ke request attributes

#### 3. **Trait**

```
app/Traits/JenjangFilterable.php
```

-   Helper methods untuk filter data berdasarkan jenjang
-   Methods: `getAdminJenjangId()`, `isAdminJenjang()`, `applyJenjangFilter()`, dll

#### 4. **Model (Updated)**

```
app/Models/User.php
```

-   Relasi baru: `assignedJenjang()`
-   Helper methods: `isAdminJenjang()`, `canAccessJenjang()`, `getAssignedJenjangName()`

#### 5. **Controller**

```
app/Http/Controllers/AdminJenjangController.php
```

-   Dashboard khusus admin jenjang
-   Statistik dan grafik per jenjang

#### 6. **Controllers (Updated)**

-   `SantriController.php` - Added trait JenjangFilterable, auto-filter
-   `WaliController.php` - Added trait JenjangFilterable, filter via relasi
-   `UserManagementController.php` - Support assign jenjang

#### 7. **Views**

```
resources/views/sidebar/admin-jenjang.blade.php
resources/views/admin-jenjang/dashboard.blade.php
```

#### 8. **Routes (Updated)**

```
routes/web.php
```

-   Route baru: `/admin-jenjang/dashboard`
-   Middleware: `AdminJenjangMiddleware`

#### 9. **Layout (Updated)**

```
resources/views/layouts/main.blade.php
```

-   Deteksi admin jenjang
-   Include sidebar yang sesuai

---

## 🔑 Konsep Penting

### Super Admin vs Admin Jenjang

| Fitur               | Super Admin       | Admin Jenjang              |
| ------------------- | ----------------- | -------------------------- |
| Dashboard           | `/dashboard`      | `/admin-jenjang/dashboard` |
| Akses Data          | **Semua Jenjang** | **Jenjang Assigned Saja**  |
| Sidebar             | `sidebar.admin`   | `sidebar.admin-jenjang`    |
| assigned_jenjang_id | `NULL`            | **Terisi**                 |
| Manajemen User      | ✅                | ❌                         |
| Master Data         | ✅                | ❌                         |
| Referral System     | ✅                | ❌                         |
| Data Santri         | ✅ (All)          | ✅ (Filtered)              |
| Tagihan             | ✅ (All)          | ✅ (Filtered)              |
| Ujian & Tryout      | ✅ (All)          | ✅ (Filtered)              |

### Field `assigned_jenjang_id`

-   **NULL**: User adalah Super Admin / Staff / Santri (akses normal)
-   **Terisi**: User adalah Admin Jenjang (akses terbatas ke jenjang tertentu)

---

## 💡 FAQ

### Q: Bagaimana cara mengubah admin biasa menjadi admin jenjang?

**A**: Edit user di Manajemen User, pilih jenjang di field "Assigned Jenjang", lalu simpan.

### Q: Bagaimana cara menghapus status admin jenjang?

**A**: Edit user di Manajemen User, kosongkan field "Assigned Jenjang", lalu simpan.

### Q: Apakah admin jenjang bisa melihat data jenjang lain?

**A**: Tidak. Semua data otomatis ter-filter hanya untuk jenjang yang di-assign.

### Q: Berapa banyak admin jenjang yang bisa dibuat?

**A**: Tidak terbatas. Anda bisa membuat multiple admin untuk satu jenjang atau satu admin per jenjang.

### Q: Apakah admin jenjang bisa mengelola user?

**A**: Tidak. Hanya Super Admin yang bisa mengelola user (Administrator, Staff, dll).

### Q: Apakah admin jenjang bisa mengubah master data?

**A**: Tidak. Master data (Jenjang, Kategori, Item Biaya) hanya bisa diubah oleh Super Admin.

### Q: Bagaimana jika saya lupa meng-assign jenjang saat membuat admin?

**A**: Tidak masalah. Admin akan menjadi Super Admin (akses penuh ke semua jenjang). Anda bisa edit nanti untuk meng-assign jenjang.

### Q: Apakah fitur ini mempengaruhi performa?

**A**: Tidak signifikan. Filter dilakukan di level database (WHERE clause) sehingga tetap efisien.

---

## 📞 Dukungan

Jika ada pertanyaan atau masalah terkait fitur Admin Jenjang, silakan hubungi:

-   **Developer**: [Your Contact]
-   **Email**: [Your Email]

---

**🎉 Selamat! Fitur Admin Jenjang siap digunakan!**
