# AGENTS.md — Panduan AI untuk Project PSB Laravel

File ini dibaca otomatis oleh semua model AI (Anthropic, Google, OpenAI, dll.) saat bekerja
di repository ini melalui tool seperti Antigravity, Cursor, Windsurf, dll.
Tujuannya: menjaga **konsistensi kode** lintas sesi dan lintas model AI.

---

## 1. STACK & VERSI

| Komponen | Versi |
|---|---|
| PHP | ^8.1 |
| Laravel | ^10.10 |
| Database | MySQL (via Laragon) |
| Package utama | yajra/laravel-datatables ^10, barryvdh/laravel-dompdf ^3.1, phpoffice/phpspreadsheet ^1.30, midtrans/midtrans-php ^2.5 |
| Frontend | Blade template, Bootstrap 5, Vanilla JS, DataTables |
| Auth | Session-based (bukan Breeze/Jetstream) + Laravel Sanctum untuk API |
| Queue | Database driver (`php artisan queue:work --tries=2`) |

---

## 2. STRUKTUR DIREKTORI

```
psb-laravel/
├── app/
│   ├── Console/          # Artisan commands & scheduled tasks
│   ├── Helpers/          # Global helper functions (ProgressHelper, dll.)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/    # Controller khusus role Admin (BiodataConfig, SeleksiPoint, dll.)
│   │   │   ├── Member/   # Controller khusus role Member
│   │   │   └── *.php     # Controller umum (SantriController, BiodataController, dll.)
│   │   ├── Middleware/   # Auth, Role, Jenjang middleware
│   │   └── Kernel.php
│   ├── Jobs/             # Queue jobs (WhatsApp blast, dll.)
│   ├── Models/           # Eloquent models
│   ├── Observers/        # Model observers
│   ├── Providers/        # Service providers
│   ├── Services/         # Business logic layer
│   │   ├── Impl/         # Service implementations (interface pattern)
│   │   └── *.php
│   └── Traits/           # Reusable traits (JenjangFilterable, dll.)
├── database/
│   ├── factories/
│   ├── migrations/       # Ordered by timestamp
│   └── seeders/
├── resources/
│   ├── views/
│   │   ├── admin/        # Views untuk role Admin
│   │   ├── admin-jenjang/# Views untuk role Admin Jenjang
│   │   ├── layouts/      # main.blade.php, dll.
│   │   ├── sidebar/      # admin.blade.php, admin-jenjang.blade.php, member.blade.php, staff.blade.php
│   │   └── *.blade.php   # Views utama (santri, profile, biodata, dll.)
│   ├── css/
│   └── js/
├── routes/
│   ├── web.php           # Semua route web (45KB, sangat besar — hati-hati editing)
│   └── api.php
└── docs/                 # Dokumentasi teknis tambahan
```

---

## 3. KONVENSI KODE YANG HARUS DIIKUTI

### 3.1 Controllers
- **Pakai dependency injection** di `__construct()` untuk Services, bukan `new Service()` langsung di method.
- **Jangan taruh business logic** di controller — delegasikan ke Service class.
- Setiap method harus **return response()->json()** untuk AJAX, atau `view()` untuk page render.
- Gunakan **`$data['key'] = value`** pattern untuk pass data ke view (bukan `compact()`).
- DataTables AJAX harus menggunakan `Yajra\DataTables\DataTables::of()`.
- Controller dalam folder `Admin/` adalah untuk fitur admin saja.

Contoh pattern yang benar:
```php
class SeleksiPointController extends Controller
{
    private SeleksiPointService $service;

    public function __construct(SeleksiPointService $service)
    {
        $this->service = $service;
    }

    public function store(Request $request)
    {
        // validasi dulu
        $validated = $request->validate([...]);
        // delegasikan ke service
        $result = $this->service->doSomething($validated);
        return response()->json(['success' => true, 'data' => $result]);
    }
}
```

### 3.2 Models
- Gunakan `protected $guarded = ['id', 'created_at', 'updated_at']` — **bukan `$fillable`** (project ini pakai guarded).
- Definisikan **semua relasi** dengan type hint return (`BelongsTo`, `HasMany`, `HasOne`).
- Gunakan **scope** untuk query yang sering diulang (`scopeSantri`, `scopeActive`, dll.).
- Untuk caching field dinamis, gunakan `Cache::remember("key_{$this->id}", 3600, fn() => ...)`.
- **Jangan hardcode** nama role — gunakan konstanta dari model atau string yang sudah ada di project (`'Santri'`, `'Admin'`).
- Model User menggunakan **dual field system**: field statis di tabel `users` + field dinamis di `user_biodata_fields` / `user_profile_fields`.

### 3.3 Services
- Service harus **tidak tahu tentang HTTP** (jangan akses `request()` di Service, pass data yang sudah diekstrak).
- Method public = **entry point**, method private = implementation detail.
- Gunakan **PHPDoc** untuk method yang kompleks.
- Jika ada interface, taruh di `Services/Impl/`, implementasi di `Services/`.
- Gunakan `Log::warning()` untuk non-fatal errors, `Log::error()` untuk fatal.
- Untuk batch processing, gunakan `chunk(50, ...)` — jangan load semua data sekaligus.

### 3.4 Views (Blade) & UI/UX (Metronic)
- Semua view ada di `resources/views/`.
- Views admin: `resources/views/admin/nama-fitur.blade.php` atau folder `admin/nama-fitur/`.
- **Layout utama**: `@extends('layouts.main')`.
- **Sidebar** di-include dari `resources/views/sidebar/` berdasarkan role user.
- **UI Framework**: Wajib menggunakan **Metronic Theme** (berbasis Bootstrap 5).
- **UI/UX Guidelines**:
  - Pastikan antarmuka intuitif dan ramah pengguna (user-friendly).
  - Gunakan komponen Metronic bawaan (cards, badges, modals, buttons, tables) agar senada dengan keseluruhan aplikasi.
  - Berikan *feedback* visual yang jelas (misal: SweetAlert2 untuk success/error, spinner saat loading AJAX).
  - DataTables: render dengan `id="datatables-xxx"` dan gunakan styling bawaan Metronic.
- Modal pattern: `id="create-xxx"`, `id="edit-xxx"`, `id="show-xxx"`.
- **Jangan inline style** kecuali benar-benar tidak bisa pakai class Bootstrap/Metronic.

### 3.5 Routes (`routes/web.php`)
- Routes dikelompokkan dengan `Route::group(['middleware' => [...]])`.
- Nama route menggunakan format: `admin.fitur.action` (contoh: `admin.santri.show`).
- **HATI-HATI** — file ini sudah sangat besar (45KB). Cek apakah route sudah ada sebelum menambah baru.

### 3.6 Migrations
- Selalu gunakan `$table->timestamps()` di setiap migration.
- Nama migration: `YYYY_MM_DD_HHMMSS_deskripsi_singkat.php`.
- Gunakan foreign keys (`$table->foreignId('user_id')->constrained()->cascadeOnDelete()`).
- **Nullable fields** → `->nullable()` jangan `->default(null)`.

---

## 4. SISTEM ROLE & AKSES

| Role | Deskripsi |
|---|---|
| `Admin` | Super admin, akses semua jenjang |
| `Admin Jenjang` | Admin terbatas, hanya akses jenjang yang di-assign (`assigned_jenjang_id`) |
| `Santri` | Calon siswa yang mendaftar |
| `Wali` | Orang tua/wali murid |
| `Staff` | Staff sekolah |
| `Member` | Member umum |

**Penting:** Fitur filter jenjang untuk Admin Jenjang menggunakan trait `JenjangFilterable`.
Selalu panggil `$this->applyJenjangFilter($query)` di DataTables controller untuk Santri.

---

## 5. SISTEM BIODATA DINAMIS

Project ini menggunakan sistem biodata **dua lapis**:

1. **Tabel statis** (`users`, `walis`): field inti yang selalu ada.
2. **Tabel dinamis** (`user_biodata_fields`, `user_profile_fields`): field tambahan yang dikonfigurasi per jenjang.

Cara akses field dinamis:
```php
// Dari model User
$user->getBiodataField('nama_field');   // biodata
$user->getProfileField('nama_field');  // profile completion

// Dari BiodataConfigService
$configService->getVisibleSteps($jenjangId, 'santri'); // 'santri' | 'wali'
$configService->getFieldsForStep($jenjangId, $stepSlug);
```

**Jangan hardcode** field biodata — selalu ambil dari `BiodataConfigService` atau `ProfileConfigService`.

---

## 6. SELEKSI POINT SYSTEM

Point seleksi dihitung otomatis oleh `SeleksiPointService`:

- `auto_age` → berdasarkan usia santri (dalam format desimal `tahun.bulan`)
- `auto_biodata_field` → berdasarkan nilai field biodata
- `auto_profile_field` → berdasarkan nilai field profile completion

Rules dicocokkan menggunakan `matchRulesValue()` dengan operator: `>=`, `<=`, `>`, `<`, `=`, `!=`, `between`, `boolean_true`, `boolean_false`, `contains`, `in`.

Setelah mengubah rules/categories, panggil `evaluateAutoPointsForJenjang($jenjangId)` untuk re-kalkulasi semua santri.

---

## 7. PAYMENT SYSTEM

- **BSI** → `BSIPaymentService`, webhook di `BSIWebhookController`
- **Midtrans** → `MidtransWebhookController`
- Status pembayaran di tabel `tagihans`: `pending`, `paid`, `settlement`, `expire`, `cancel`
- Jenis tagihan (`item_type`): `formulir`, `term`, `spp`

---

## 8. ATURAN SAAT MENGEDIT

### ✅ LAKUKAN
- **Deteksi Bug Proaktif:** Saat diminta membuat fitur baru, Anda WAJIB menganalisis dampak kodenya terhadap keseluruhan sistem (terutama yang berkaitan dengan relasi database dan hitungan point/keuangan). Selalu pikirkan kasus *edge-case* dan antisipasi bug sebelum fitur di-deploy.
- Cek file yang ada di `app/Services/` sebelum membuat service baru — mungkin sudah ada.
- Cek `routes/web.php` terlebih dahulu sebelum membuat route baru.
- Gunakan `cache()->remember()` untuk data yang sering diakses dan jarang berubah.
- Saat membuat migration baru, jalankan `php artisan migrate` untuk verifikasi.
- Saat membuat fitur baru di Admin, tambahkan link di sidebar `resources/views/sidebar/admin.blade.php`.
- Gunakan `Log::info()` / `Log::warning()` untuk debugging dan audit trail.
- Semua form submit wajib pakai **AJAX + SweetAlert2** (jangan form submit biasa) demi UX yang mulus.

### ❌ JANGAN
- Jangan buat logic bisnis di dalam Blade template.
- Jangan gunakan `dd()` atau `var_dump()` di production code.
- Jangan ubah `routes/web.php` secara besar-besaran tanpa memeriksa seluruh isi file terlebih dahulu.
- Jangan pakai `$fillable` di Model — project ini konsisten menggunakan `$guarded`.
- Jangan akses `request()` di dalam Service class.
- Jangan hardcode URL — gunakan `route()` helper.
- Jangan taro file `.old` — hapus saja atau beri comment jika belum yakin.

---

## 9. NAMING CONVENTIONS

| Item | Format | Contoh |
|---|---|---|
| Controller | PascalCase + `Controller` | `SeleksiPointController` |
| Service | PascalCase + `Service` | `SeleksiPointService` |
| Model | PascalCase singular | `StudentSeleksiPoint` |
| Migration | snake_case | `create_seleksi_point_rules_table` |
| View | kebab-case + `.blade.php` | `admin/seleksi-point/index.blade.php` |
| Route name | dot.notation | `admin.seleksi-point.index` |
| JS variable | camelCase | `seleksiPointTable` |
| CSS class (custom) | kebab-case | `.btn-seleksi-point` |
| Column DB | snake_case | `jenjang_id`, `is_active` |

---

## 10. KONTEKS BISNIS

Project ini adalah **Penerimaan Santri Baru (PSB)** — sistem pendaftaran untuk sekolah berbasis pesantren.

Alur pendaftaran santri:
1. Registrasi → 2. Bayar Formulir → 3. Isi Biodata Anak → 4. Biodata Orang Tua → 5. Form Keuangan → 6. Form Kesiapan → 7. Survey → 8. Bayar Term

Istilah kunci:
- **Jenjang**: Tingkat pendidikan (SD, SMP, SMA, dll.) — bisa berbeda konfigurasi per jenjang
- **Kategori**: Kategori kelas dalam jenjang
- **Santri**: Calon siswa yang mendaftar
- **Wali**: Orang tua/wali santri (ayah, ibu, wali)
- **Biodata**: Data diri santri (dinamis per jenjang)
- **Profile Completion**: Kelengkapan profil tambahan pasca registrasi
- **Seleksi Point**: Sistem penilaian otomatis untuk proses seleksi
- **Term**: Persetujuan/perjanjian yang harus ditandatangani
- **Tagihan**: Invoice pembayaran
