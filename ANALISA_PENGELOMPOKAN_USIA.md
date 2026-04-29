# Analisa Step-by-Step Implementasi Fitur Pengelompokan Usia

## 1. OVERVIEW FITUR

### 1.1 Deskripsi Fitur

Fitur pengelompokan usia otomatis untuk jenjang tertentu (dapat diaktifkan/nonaktifkan per jenjang) yang akan:

-   Otomatis mengelompokkan siswa berdasarkan tanggal lahir saat mengisi biodata
-   **Referensi tanggal bisa berbeda per jenjang** (disimpan di `jenjangs.age_grouping_reference_date`)
-   Menggunakan konfigurasi fleksibel dari tabel `age_group_configs` (bukan hardcode)
-   Menyimpan kelompok usia ke database
-   Memungkinkan admin untuk generate ulang pengelompokan untuk data yang sudah ada
-   Admin bisa manage konfigurasi kelompok usia per jenjang melalui interface

### 1.2 Aturan Pengelompokan PAUD (Contoh)

-   **KB (Kelompok Bermain)**: 2 - 3 tahun 11 bulan (24 - 47 bulan)
-   **TK A**: 4 - 4 tahun 11 bulan (48 - 59 bulan)
-   **TK B**: 5 - 6 tahun (60 - 72 bulan)
-   **Tanggal Referensi**: Default 1 April 2026, tapi bisa diubah per jenjang

**Catatan:** Aturan ini disimpan di tabel `age_group_configs`, jadi bisa berbeda untuk jenjang lain.

### 1.3 Scope Implementasi

-   Fitur dapat diaktifkan/nonaktifkan per jenjang (seperti `titip_akte`, `du_active`, `profile_active`)
-   Otomatis trigger saat user mengisi/update tanggal lahir di biodata
-   Admin dapat generate ulang pengelompokan untuk semua siswa di jenjang tertentu
-   Data kelompok usia disimpan di tabel pivot `user_age_groups` (tidak mengubah struktur tabel `users`)

---

## 2. ANALISA DATABASE

### 2.1 Tabel yang Terlibat

#### A. Tabel `jenjangs`

**Kolom yang perlu ditambahkan:**

-   `age_grouping_active` (boolean, default: 0) - Flag untuk mengaktifkan fitur pengelompokan usia
-   `age_grouping_reference_date` (date, nullable) - Tanggal referensi perhitungan usia (default: 2026-04-01)

#### B. Tabel Baru: `age_group_configs` ✅ **DIGUNAKAN**

Tabel untuk menyimpan konfigurasi kelompok usia per jenjang:

```sql
- id
- jenjang_id (foreign key ke jenjangs, onDelete cascade)
- group_name (string, 50) - Nama kelompok: KB, TK A, TK B, dll
- min_age_months (integer) - Usia minimum dalam bulan
- max_age_months (integer) - Usia maksimum dalam bulan
- order (integer) - Urutan tampil
- is_active (boolean, default: true) - Aktif/nonaktif
- timestamps
```

**Contoh data untuk PAUD:**

-   jenjang_id: 1, group_name: "KB", min_age_months: 24, max_age_months: 47, order: 1
-   jenjang_id: 1, group_name: "TK A", min_age_months: 48, max_age_months: 59, order: 2
-   jenjang_id: 1, group_name: "TK B", min_age_months: 60, max_age_months: 72, order: 3

### 2.2 Struktur Database

**Struktur yang digunakan:**

-   **Tabel `jenjangs`**:
    -   `age_grouping_active` (boolean) - Flag untuk mengaktifkan fitur pengelompokan usia
    -   `age_grouping_reference_date` (date, nullable) - Tanggal referensi perhitungan usia (bisa berbeda per jenjang)
-   **Tabel `age_group_configs`**:
    -   Menyimpan konfigurasi kelompok usia per jenjang
    -   Setiap jenjang bisa punya konfigurasi berbeda
    -   Admin bisa manage konfigurasi melalui interface
-   **Tabel `user_age_groups`** (Pivot/Relasi):
    -   Menyimpan assignment kelompok usia per user
    -   `user_id` (foreign key ke users)
    -   `age_group` (string) - Hasil pengelompokan (KB, TK A, TK B, dll)
    -   `reference_date` (date) - Tanggal referensi yang digunakan saat assign
    -   `created_at`, `updated_at` - Timestamp

---

## 3. STEP-BY-STEP IMPLEMENTASI

### STEP 1: Database Migration

#### 1.1 Migration: Tambah kolom ke tabel `jenjangs`

**File:** `database/migrations/YYYY_MM_DD_HHMMSS_add_age_grouping_to_jenjangs_table.php`

```php
Schema::table('jenjangs', function (Blueprint $table) {
    $table->boolean('age_grouping_active')->default(false)->after('profile_active');
    $table->date('age_grouping_reference_date')->nullable()->after('age_grouping_active');
});
```

#### 1.2 Migration: Buat tabel `user_age_groups` (Pivot)

**File:** `database/migrations/YYYY_MM_DD_HHMMSS_create_user_age_groups_table.php`

```php
Schema::create('user_age_groups', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')
        ->constrained('users')
        ->onDelete('cascade')
        ->comment('User yang di-assign kelompok usia');
    $table->string('age_group', 50)
        ->comment('Kelompok usia: KB, TK A, TK B, dll');
    $table->date('reference_date')
        ->comment('Tanggal referensi yang digunakan saat assign');
    $table->timestamps();

    $table->unique('user_id', 'idx_user_age_groups_user_unique');
    $table->index('age_group', 'idx_user_age_groups_age_group');
    $table->index(['user_id', 'age_group'], 'idx_user_age_groups_user_group');
});
```

#### 1.3 Migration: Buat tabel `age_group_configs`

**File:** `database/migrations/YYYY_MM_DD_HHMMSS_create_age_group_configs_table.php`

```php
Schema::create('age_group_configs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('jenjang_id')->constrained('jenjangs')->onDelete('cascade');
    $table->string('group_name', 50)->comment('Nama kelompok: KB, TK A, TK B, dll');
    $table->integer('min_age_months')->comment('Usia minimum dalam bulan');
    $table->integer('max_age_months')->comment('Usia maksimum dalam bulan');
    $table->integer('order')->default(0)->comment('Urutan tampil');
    $table->boolean('is_active')->default(true)->comment('Aktif/nonaktif');
    $table->timestamps();

    $table->index('jenjang_id', 'idx_age_group_configs_jenjang');
    $table->index(['jenjang_id', 'is_active'], 'idx_age_group_configs_jenjang_active');
});
```

---

### STEP 2: Model Updates

#### 2.1 Update Model `Jenjang`

**File:** `app/Models/Jenjang.php`

Tambahkan ke `$fillable` atau pastikan `$guarded` tidak memblokir:

-   `age_grouping_active`
-   `age_grouping_reference_date`

Tambahkan relationship:

```php
/**
 * Get age group configurations for this jenjang
 */
public function ageGroupConfigs(): HasMany
{
    return $this->hasMany(AgeGroupConfig::class, 'jenjang_id')
        ->where('is_active', true)
        ->orderBy('order');
}
```

#### 2.2 Buat Model `AgeGroupConfig`

**File:** `app/Models/AgeGroupConfig.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgeGroupConfig extends Model
{
    use HasFactory;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'is_active' => 'boolean',
        'min_age_months' => 'integer',
        'max_age_months' => 'integer',
        'order' => 'integer',
    ];

    /**
     * Get the jenjang that owns this config
     */
    public function jenjang(): BelongsTo
    {
        return $this->belongsTo(Jenjang::class);
    }

    /**
     * Scope a query to only include active configs
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Check if age in months falls within this group's range
     */
    public function matchesAge(int $ageInMonths): bool
    {
        return $ageInMonths >= $this->min_age_months && $ageInMonths <= $this->max_age_months;
    }
}
```

#### 2.3 Buat Model `UserAgeGroup`

**File:** `app/Models/UserAgeGroup.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAgeGroup extends Model
{
    use HasFactory;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'reference_date' => 'date',
    ];

    /**
     * Get the user that owns this age group assignment
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

#### 2.4 Update Model `User`

**File:** `app/Models/User.php`

Tambahkan relationship:

```php
/**
 * Get the age group assignment for this user
 */
public function userAgeGroup(): HasOne
{
    return $this->hasOne(UserAgeGroup::class);
}

/**
 * Get age group name for this user
 */
public function getAgeGroupAttribute(): ?string
{
    return $this->userAgeGroup?->age_group;
}
```

---

### STEP 3: Service Layer

#### 3.1 Buat Service: `AgeGroupingService`

**File:** `app/Services/AgeGroupingService.php`

**Fungsi utama:**

1. `calculateAgeGroup($tanggalLahir, $referenceDate, $jenjangId = null)` - Hitung kelompok usia
2. `assignAgeGroup(User $user)` - Assign kelompok usia ke user
3. `bulkAssignAgeGroup($jenjangId)` - Generate untuk semua siswa di jenjang

**Logic perhitungan (menggunakan config dari database):**

```php
public static function calculateAgeGroup($tanggalLahir, $referenceDate = '2026-04-01', $jenjangId = null): ?string
{
    try {
        if (!$tanggalLahir || !$jenjangId) {
            return null;
        }

        $birthDate = Carbon::parse($tanggalLahir);
        $refDate = Carbon::parse($referenceDate);

        // Calculate age in months
        $ageInMonths = $birthDate->diffInMonths($refDate);

        // Get jenjang dengan configs
        $jenjang = Jenjang::with(['ageGroupConfigs' => function($query) {
            $query->active()->orderBy('order');
        }])->find($jenjangId);

        if (!$jenjang || !$jenjang->age_grouping_active) {
            return null;
        }

        // Cari config yang sesuai dengan usia
        foreach ($jenjang->ageGroupConfigs as $config) {
            if ($config->matchesAge($ageInMonths)) {
                return $config->group_name;
            }
        }

        return null; // Tidak masuk kategori manapun
    } catch (\Exception $e) {
        Log::error('Error calculating age group: ' . $e->getMessage(), [
            'tanggal_lahir' => $tanggalLahir,
            'reference_date' => $referenceDate,
            'jenjang_id' => $jenjangId
        ]);
        return null;
    }
}
```

---

### STEP 4: Controller Updates

#### 4.1 Update `BiodataController`

**File:** `app/Http/Controllers/BiodataController.php`

**Lokasi:** Method `santri1()` dan method lain yang update `tanggal_lahir`

**Tambahkan setelah update tanggal_lahir:**

```php
// Setelah line 175: 'tanggal_lahir' => $input['birthday'],
// Tambahkan:
if (isset($input['birthday'])) {
    $user = User::find($userId);
    if ($user && $user->jenjang) {
        AgeGroupingService::assignAgeGroup($user);
    }
}
```

**Lakukan hal yang sama di method lain yang update tanggal_lahir:**

-   `santri2()`, `santri3()`, dll jika ada
-   Method update lainnya

#### 4.2 Update `JenjangController`

**File:** `app/Http/Controllers/JenjangController.php`

**Update method `save()`:**

```php
$payload = [
    // ... existing fields
    'age_grouping_active' => $request->input('age_grouping_active') == '1' ? 1 : 0,
    'age_grouping_reference_date' => $request->input('age_grouping_reference_date'),
];
```

#### 4.3 Buat Controller: `AgeGroupingController` (untuk admin generate)

**File:** `app/Http/Controllers/AgeGroupingController.php`

**Method:**

-   `generateForJenjang($jenjangId)` - Generate untuk semua siswa di jenjang
-   `generateForUser($userId)` - Generate untuk satu user

#### 4.4 Buat Controller: `AgeGroupConfigController` (untuk manage config)

**File:** `app/Http/Controllers/AgeGroupConfigController.php`

**Method:**

-   `index($jenjangId)` - List config untuk jenjang tertentu
-   `store(Request $request, $jenjangId)` - Simpan config baru
-   `update(Request $request, $id)` - Update config
-   `destroy($id)` - Hapus config
-   `getData($id)` - Get data config untuk edit

---

### STEP 5: View Updates

#### 5.1 Update View Admin Jenjang

**File:** `resources/views/admin/jenjang.blade.php`

**Tambahkan di form modal (setelah profile_active):**

```blade
<div class="row">
    <div class="col-lg-6">
        <div class="form-check form-switch">
            <input type="hidden" name="age_grouping_active" value="0">
            <input class="form-check-input" type="checkbox" id="age_grouping_active"
                name="age_grouping_active" value="1">
            <label class="form-check-label" for="age_grouping_active">
                Pengelompokan Usia Aktif
            </label>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="form-floating mb-3">
            <input type="date" class="form-control" id="age_grouping_reference_date"
                name="age_grouping_reference_date" value="2026-04-01" />
            <label for="age_grouping_reference_date">Tanggal Referensi</label>
            <small class="text-muted">Tanggal referensi bisa berbeda per jenjang</small>
        </div>
    </div>
</div>
<div class="row mt-2">
    <div class="col-12">
        <a href="{{ route('admin.age-group-config.index', ['jenjang_id' => ':jenjang_id']) }}"
           class="btn btn-sm btn-info btn-manage-config"
           data-jenjang-id=":jenjang_id"
           style="display: none;">
            <i class="ki-outline ki-settings"></i> Kelola Konfigurasi Kelompok Usia
        </a>
    </div>
</div>
```

**Note:** Button "Kelola Konfigurasi" akan muncul setelah jenjang disimpan dan memiliki ID.

#### 5.1a Buat View: Manage Age Group Config

**File:** `resources/views/admin/age_group_config.blade.php`

View untuk manage konfigurasi kelompok usia per jenjang (mirip dengan view jenjang, menggunakan DataTable).

**Update DataTable columns:**

```javascript
{
    data: 'age_grouping_active',
    render: function(data, type, row) {
        return data ? '<span class="badge bg-success">Aktif</span>' :
            '<span class="badge bg-secondary">Nonaktif</span>';
    }
}
```

**Update JavaScript untuk load data:**

```javascript
$("#age_grouping_active").prop("checked", data.age_grouping_active == 1);
$("#age_grouping_reference_date").val(
    data.age_grouping_reference_date || "2026-04-01"
);
```

#### 5.2 Update View Admin Santri

**File:** `resources/views/admin/santri.blade.php`

**Tambahkan kolom Age Group di tabel (opsional, untuk display):**

```javascript
{
    data: 'age_group',
    render: function(data, type, row) {
        return data ? `<span class="badge bg-info">${data}</span>` : '-';
    }
}
```

**Tambahkan button untuk generate (di action column atau di toolbar):**

```blade
<button class="btn btn-sm btn-warning btn-generate-age-group"
    data-jenjang-id="{{ $jenjangId ?? '' }}"
    title="Generate Pengelompokan Usia">
    <i class="ki-outline ki-refresh"></i> Generate Age Group
</button>
```

#### 5.3 Update View Biodata (Opsional)

**File:** `resources/views/biodata.blade.php`

**Tampilkan kelompok usia yang sudah ter-assign (read-only):**

```blade
@if($user->age_group && $user->jenjang && $user->jenjang->age_grouping_active)
    <div class="alert alert-info">
        <strong>Kelompok Usia:</strong> {{ $user->age_group }}
    </div>
@endif
```

---

### STEP 6: Routes

#### 6.1 Tambah Routes

**File:** `routes/web.php`

```php
// Di dalam group admin
Route::prefix('admin/age-grouping')->name('admin.age-grouping.')->group(function () {
    Route::post('/generate/jenjang/{jenjangId}', [AgeGroupingController::class, 'generateForJenjang'])
        ->name('generate.jenjang');
    Route::post('/generate/user/{userId}', [AgeGroupingController::class, 'generateForUser'])
        ->name('generate.user');
});

// Routes untuk manage age group config
Route::prefix('admin/age-group-config')->name('admin.age-group-config.')->group(function () {
    Route::get('/', [AgeGroupConfigController::class, 'index'])->name('index');
    Route::post('/', [AgeGroupConfigController::class, 'store'])->name('store');
    Route::get('/{id}', [AgeGroupConfigController::class, 'getData'])->name('get-data');
    Route::put('/{id}', [AgeGroupConfigController::class, 'update'])->name('update');
    Route::delete('/{id}', [AgeGroupConfigController::class, 'destroy'])->name('destroy');
});
```

---

### STEP 7: JavaScript/AJAX

#### 7.1 Script untuk Generate (Admin Santri)

**File:** `resources/views/admin/santri.blade.php` (di @push('scripts'))

```javascript
$(document).on("click", ".btn-generate-age-group", function () {
    const jenjangId = $(this).data("jenjang-id");

    if (!jenjangId) {
        Swal.fire({
            icon: "warning",
            title: "Peringatan",
            text: "Pilih jenjang terlebih dahulu",
        });
        return;
    }

    Swal.fire({
        title: "Generate Pengelompokan Usia?",
        text: "Sistem akan mengupdate kelompok usia untuk semua siswa di jenjang ini",
        icon: "question",
        showCancelButton: true,
        confirmButtonText: "Ya, Generate",
        cancelButtonText: "Batal",
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: "Memproses...",
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                },
            });

            $.ajax({
                url: `/admin/age-grouping/generate/jenjang/${jenjangId}`,
                method: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                },
                success: function (response) {
                    Swal.fire({
                        icon: "success",
                        title: "Berhasil",
                        text:
                            response.message ||
                            "Pengelompokan usia berhasil di-generate",
                        timer: 2000,
                    }).then(() => {
                        $("#tbl_list").DataTable().ajax.reload();
                    });
                },
                error: function (xhr) {
                    Swal.fire({
                        icon: "error",
                        title: "Error",
                        text: xhr.responseJSON?.message || "Terjadi kesalahan",
                    });
                },
            });
        }
    });
});
```

---

### STEP 8: Testing & Validation

#### 8.1 Test Cases

**Test 1: Aktifkan fitur di jenjang PAUD**

-   Login sebagai admin
-   Edit jenjang PAUD
-   Aktifkan "Pengelompokan Usia Aktif"
-   Set tanggal referensi: 2026-04-01
-   Save
-   Verify: Kolom `age_grouping_active` = 1 di database

**Test 2: User mengisi tanggal lahir**

-   Login sebagai santri dengan jenjang PAUD (yang sudah aktif fiturnya)
-   Isi biodata dengan tanggal lahir:
    -   2023-05-01 (harusnya KB - 35 bulan)
    -   2022-04-01 (harusnya TK A - 48 bulan)
    -   2021-04-01 (harusnya TK B - 60 bulan)
-   Verify: Kolom `age_group` ter-update otomatis

**Test 3: Admin generate untuk semua siswa**

-   Login sebagai admin
-   Pilih jenjang PAUD
-   Klik "Generate Age Group"
-   Verify: Semua siswa di jenjang PAUD ter-update `age_group`-nya

**Test 4: Nonaktifkan fitur**

-   Nonaktifkan "Pengelompokan Usia Aktif" di jenjang
-   User update tanggal lahir
-   Verify: `age_group` tidak ter-update

**Test 5: Edge Cases**

-   Tanggal lahir di luar range (misal: 1 tahun atau 7 tahun)
-   Verify: `age_group` = null
-   Tanggal lahir null
-   Verify: Tidak error, `age_group` = null

---

## 4. IMPLEMENTASI DETAIL PER FILE

### 4.1 Migration Files

**Migration 1: Add age_grouping to jenjangs**

```php
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jenjangs', function (Blueprint $table) {
            $table->boolean('age_grouping_active')->default(false)
                ->after('profile_active')
                ->comment('Aktifkan pengelompokan usia otomatis');
            $table->date('age_grouping_reference_date')->nullable()
                ->after('age_grouping_active')
                ->comment('Tanggal referensi perhitungan usia (default: 2026-04-01)');
        });
    }

    public function down(): void
    {
        Schema::table('jenjangs', function (Blueprint $table) {
            $table->dropColumn(['age_grouping_active', 'age_grouping_reference_date']);
        });
    }
};
```

**Migration 2: Create user_age_groups table**

```php
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_age_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->onDelete('cascade')
                ->comment('User yang di-assign kelompok usia');
            $table->string('age_group', 50)
                ->comment('Kelompok usia: KB, TK A, TK B, dll');
            $table->date('reference_date')
                ->comment('Tanggal referensi yang digunakan saat assign');
            $table->timestamps();

            $table->unique('user_id', 'idx_user_age_groups_user_unique');
            $table->index('age_group', 'idx_user_age_groups_age_group');
            $table->index(['user_id', 'age_group'], 'idx_user_age_groups_user_group');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_age_groups');
    }
};
```

**Migration 3: Create age_group_configs table**

```php
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('age_group_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenjang_id')
                ->constrained('jenjangs')
                ->onDelete('cascade')
                ->comment('Jenjang yang menggunakan konfigurasi ini');
            $table->string('group_name', 50)
                ->comment('Nama kelompok: KB, TK A, TK B, dll');
            $table->integer('min_age_months')
                ->comment('Usia minimum dalam bulan');
            $table->integer('max_age_months')
                ->comment('Usia maksimum dalam bulan');
            $table->integer('order')->default(0)
                ->comment('Urutan tampil (untuk sorting)');
            $table->boolean('is_active')->default(true)
                ->comment('Aktif/nonaktif konfigurasi ini');
            $table->timestamps();

            $table->index('jenjang_id', 'idx_age_group_configs_jenjang');
            $table->index(['jenjang_id', 'is_active'], 'idx_age_group_configs_jenjang_active');
            $table->index('order', 'idx_age_group_configs_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('age_group_configs');
    }
};
```

### 4.2 Service File

**File: `app/Services/AgeGroupingService.php`**

```php
<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserAgeGroup;
use App\Models\Jenjang;
use App\Models\AgeGroupConfig;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AgeGroupingService
{
    /**
     * Calculate age group based on birth date and reference date
     * Menggunakan konfigurasi dari tabel age_group_configs
     *
     * @param string|Carbon $tanggalLahir
     * @param string|Carbon $referenceDate
     * @param int|null $jenjangId
     * @return string|null
     */
    public static function calculateAgeGroup($tanggalLahir, $referenceDate = '2026-04-01', $jenjangId = null): ?string
    {
        try {
            if (!$tanggalLahir || !$jenjangId) {
                return null;
            }

            $birthDate = Carbon::parse($tanggalLahir);
            $refDate = Carbon::parse($referenceDate);

            // Calculate age in months
            $ageInMonths = $birthDate->diffInMonths($refDate);

            // Get jenjang dengan configs (dengan caching untuk performa)
            $jenjang = Jenjang::with(['ageGroupConfigs' => function($query) {
                $query->active()->orderBy('order');
            }])->find($jenjangId);

            if (!$jenjang || !$jenjang->age_grouping_active) {
                return null;
            }

            // Cari config yang sesuai dengan usia
            foreach ($jenjang->ageGroupConfigs as $config) {
                if ($config->matchesAge($ageInMonths)) {
                    return $config->group_name;
                }
            }

            return null; // Tidak masuk kategori manapun
        } catch (\Exception $e) {
            Log::error('Error calculating age group: ' . $e->getMessage(), [
                'tanggal_lahir' => $tanggalLahir,
                'reference_date' => $referenceDate,
                'jenjang_id' => $jenjangId
            ]);
            return null;
        }
    }

    /**
     * Assign age group to user
     *
     * @param User $user
     * @return bool
     */
    public static function assignAgeGroup(User $user): bool
    {
        try {
            // Reload jenjang relationship
            if (!$user->relationLoaded('jenjang')) {
                $user->load('jenjang.jenjangKategori');
            }

            // Check if age grouping is active for this jenjang
            if (!$user->jenjang || !$user->jenjang->age_grouping_active) {
                return false;
            }

            if (!$user->tanggal_lahir) {
                // Hapus assignment jika tanggal lahir tidak ada
                $user->userAgeGroup?->delete();
                return false;
            }

            $referenceDate = $user->jenjang->age_grouping_reference_date ?? '2026-04-01';
            $ageGroup = self::calculateAgeGroup(
                $user->tanggal_lahir,
                $referenceDate,
                $user->jenjang_id
            );

            // Update atau create user_age_groups
            UserAgeGroup::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'age_group' => $ageGroup,
                    'reference_date' => $referenceDate,
                ]
            );

            return true;
        } catch (\Exception $e) {
            Log::error('Error assigning age group: ' . $e->getMessage(), [
                'user_id' => $user->id
            ]);
            return false;
        }
    }

    /**
     * Bulk assign age group for all users in a jenjang
     *
     * @param int $jenjangId
     * @return array
     */
    public static function bulkAssignAgeGroup(int $jenjangId): array
    {
        $jenjang = Jenjang::with(['ageGroupConfigs' => function($query) {
            $query->active()->orderBy('order');
        }])->findOrFail($jenjangId);

        if (!$jenjang->age_grouping_active) {
            return [
                'success' => false,
                'message' => 'Pengelompokan usia tidak aktif untuk jenjang ini',
                'processed' => 0,
                'updated' => 0
            ];
        }

        // Check if config exists
        if ($jenjang->ageGroupConfigs->isEmpty()) {
            return [
                'success' => false,
                'message' => 'Konfigurasi kelompok usia belum dibuat untuk jenjang ini. Silakan buat konfigurasi terlebih dahulu.',
                'processed' => 0,
                'updated' => 0
            ];
        }

        $users = User::where('jenjang_id', $jenjangId)
            ->whereNotNull('tanggal_lahir')
            ->get();

        $processed = 0;
        $updated = 0;
        $referenceDate = $jenjang->age_grouping_reference_date ?? '2026-04-01';

        foreach ($users as $user) {
            $processed++;
            $ageGroup = self::calculateAgeGroup(
                $user->tanggal_lahir,
                $referenceDate,
                $jenjangId
            );

            // Get current age group from pivot table
            $currentAgeGroup = $user->userAgeGroup?->age_group;

            if ($currentAgeGroup !== $ageGroup) {
                UserAgeGroup::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'age_group' => $ageGroup,
                        'reference_date' => $referenceDate,
                    ]
                );
                $updated++;
            }
        }

        return [
            'success' => true,
            'message' => "Berhasil memproses {$processed} siswa, {$updated} data ter-update",
            'processed' => $processed,
            'updated' => $updated
        ];
    }
}
```

### 4.3 Controller File

**File: `app/Http/Controllers/AgeGroupingController.php`**

```php
<?php

namespace App\Http\Controllers;

use App\Services\AgeGroupingService;
use App\Models\Jenjang;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class AgeGroupingController extends Controller
{
    /**
     * Generate age group for all users in a jenjang
     */
    public function generateForJenjang(Request $request, $jenjangId)
    {
        try {
            $jenjang = Jenjang::findOrFail($jenjangId);

            $result = AgeGroupingService::bulkAssignAgeGroup($jenjangId);

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => $result['message'],
                    'data' => $result
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message']
                ], 400);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate age group for a single user
     */
    public function generateForUser(Request $request, $userId)
    {
        try {
            $user = User::findOrFail($userId);

            $success = AgeGroupingService::assignAgeGroup($user);

            if ($success) {
                return response()->json([
                    'success' => true,
                    'message' => 'Kelompok usia berhasil di-update',
                    'age_group' => $user->age_group
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Pengelompokan usia tidak aktif untuk jenjang ini atau tanggal lahir tidak tersedia'
                ], 400);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }
}
```

### 4.4 Controller File: AgeGroupConfigController

**File: `app/Http/Controllers/AgeGroupConfigController.php`**

```php
<?php

namespace App\Http\Controllers;

use App\Models\AgeGroupConfig;
use App\Models\Jenjang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Yajra\DataTables\DataTables;

class AgeGroupConfigController extends Controller
{
    /**
     * Index page - list configs for a jenjang
     */
    public function index(Request $request)
    {
        $jenjangId = $request->input('jenjang_id');

        if (!$jenjangId) {
            return redirect()->route('admin.jenjang.index')
                ->with('error', 'Pilih jenjang terlebih dahulu');
        }

        $jenjang = Jenjang::findOrFail($jenjangId);

        if (request()->ajax()) {
            $query = AgeGroupConfig::where('jenjang_id', $jenjangId);
            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('age_range', function ($row) {
                    $yearsMin = floor($row->min_age_months / 12);
                    $monthsMin = $row->min_age_months % 12;
                    $yearsMax = floor($row->max_age_months / 12);
                    $monthsMax = $row->max_age_months % 12;

                    $minStr = $yearsMin . ' tahun';
                    if ($monthsMin > 0) {
                        $minStr .= ' ' . $monthsMin . ' bulan';
                    }

                    $maxStr = $yearsMax . ' tahun';
                    if ($monthsMax > 0) {
                        $maxStr .= ' ' . $monthsMax . ' bulan';
                    }

                    return $minStr . ' - ' . $maxStr . '<br><small>(' . $row->min_age_months . ' - ' . $row->max_age_months . ' bulan)</small>';
                })
                ->addColumn('action', function ($row) {
                    return <<<EOD
                        <div class="btn-group btn-group-sm" role="group">
                            <div class="badge text-light bg-primary btn-detail"
                                 role="button"
                                 data-id="$row->id"
                                 data-bs-toggle="modal"
                                 data-bs-target="#modal-config">Ubah</div>
                            <div class="badge text-light bg-danger btn-delete"
                                 role="button"
                                 data-id="$row->id">Hapus</div>
                        </div>
                    EOD;
                })
                ->rawColumns(['age_range', 'action'])
                ->make();
        }

        $data['page_title'] = 'Konfigurasi Kelompok Usia - ' . $jenjang->jenjang;
        $data['user'] = Session::get('user');
        $data['jenjang'] = $jenjang;
        $data['jenjang_id'] = $jenjangId;

        return view('admin.age_group_config', $data);
    }

    /**
     * Get config data for edit
     */
    public function getData(Request $request)
    {
        $id = $request->input('id');
        $data = AgeGroupConfig::findOrFail($id);
        return response()->json($data);
    }

    /**
     * Store new config
     */
    public function store(Request $request)
    {
        $request->validate([
            'jenjang_id' => 'required|exists:jenjangs,id',
            'group_name' => 'required|string|max:50',
            'min_age_months' => 'required|integer|min:0',
            'max_age_months' => 'required|integer|min:0|gte:min_age_months',
            'order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        AgeGroupConfig::create([
            'jenjang_id' => $request->jenjang_id,
            'group_name' => $request->group_name,
            'min_age_months' => $request->min_age_months,
            'max_age_months' => $request->max_age_months,
            'order' => $request->order ?? 0,
            'is_active' => $request->has('is_active') ? 1 : 0,
        ]);

        return redirect()->back()->with('success', 'Konfigurasi berhasil ditambahkan!');
    }

    /**
     * Update config
     */
    public function update(Request $request, $id)
    {
        $config = AgeGroupConfig::findOrFail($id);

        $request->validate([
            'group_name' => 'required|string|max:50',
            'min_age_months' => 'required|integer|min:0',
            'max_age_months' => 'required|integer|min:0|gte:min_age_months',
            'order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $config->update([
            'group_name' => $request->group_name,
            'min_age_months' => $request->min_age_months,
            'max_age_months' => $request->max_age_months,
            'order' => $request->order ?? $config->order,
            'is_active' => $request->has('is_active') ? 1 : 0,
        ]);

        return redirect()->back()->with('success', 'Konfigurasi berhasil diupdate!');
    }

    /**
     * Delete config
     */
    public function destroy($id)
    {
        $config = AgeGroupConfig::findOrFail($id);
        $config->delete();

        return redirect()->back()->with('success', 'Konfigurasi berhasil dihapus!');
    }
}
```

---

## 5. CHECKLIST IMPLEMENTASI

### Phase 1: Database & Model

-   [ ] Buat migration untuk tambah kolom `age_grouping_active` dan `age_grouping_reference_date` di `jenjangs`
-   [ ] Buat migration untuk tabel `user_age_groups` (pivot)
-   [ ] Buat migration untuk tabel `age_group_configs`
-   [ ] Run migrations
-   [ ] Update Model `Jenjang` (tambah relationship `ageGroupConfigs`)
-   [ ] Buat Model `AgeGroupConfig` dengan method `matchesAge()`
-   [ ] Buat Model `UserAgeGroup` (pivot)
-   [ ] Update Model `User` (tambah relationship `userAgeGroup` dan accessor `age_group`)

### Phase 2: Service Layer

-   [ ] Buat `AgeGroupingService` dengan method `calculateAgeGroup()`
-   [ ] Implementasi method `assignAgeGroup()`
-   [ ] Implementasi method `bulkAssignAgeGroup()`
-   [ ] Test service dengan berbagai skenario tanggal lahir

### Phase 3: Controller Updates

-   [ ] Update `BiodataController` - trigger saat update tanggal lahir
-   [ ] Update `JenjangController` - handle save age_grouping settings
-   [ ] Buat `AgeGroupingController` untuk admin generate
-   [ ] Buat `AgeGroupConfigController` untuk manage config
-   [ ] Tambah routes untuk age grouping
-   [ ] Tambah routes untuk age group config

### Phase 4: View Updates

-   [ ] Update `admin/jenjang.blade.php` - tambah form fields untuk age_grouping
-   [ ] Update `admin/jenjang.blade.php` - update DataTable columns
-   [ ] Update `admin/jenjang.blade.php` - update JavaScript untuk load/save
-   [ ] Update `admin/jenjang.blade.php` - tambah button "Kelola Konfigurasi"
-   [ ] Buat view `admin/age_group_config.blade.php` - untuk manage config
-   [ ] Update `admin/santri.blade.php` - tambah kolom age_group (opsional)
-   [ ] Update `admin/santri.blade.php` - tambah button generate
-   [ ] Update `biodata.blade.php` - tampilkan age_group (opsional)

### Phase 5: Testing

-   [ ] Test aktifkan/nonaktifkan fitur di admin
-   [ ] Test set tanggal referensi berbeda per jenjang
-   [ ] Test create/edit/delete age group config
-   [ ] Test auto-assign saat user isi tanggal lahir
-   [ ] Test bulk generate dari admin
-   [ ] Test edge cases (tanggal lahir null, di luar range, dll)
-   [ ] Test dengan multiple jenjang (PAUD aktif dengan config berbeda, non-PAUD nonaktif)
-   [ ] Test validasi: min_age_months harus <= max_age_months

### Phase 6: Documentation & Cleanup

-   [ ] Update dokumentasi jika ada
-   [ ] Code review
-   [ ] Optimasi query jika diperlukan
-   [ ] Add logging untuk debugging

---

## 6. CATATAN PENTING

### 6.1 Perhitungan Usia

-   Gunakan `Carbon::diffInMonths()` untuk akurasi perhitungan bulan
-   Pastikan timezone konsisten
-   **Tanggal referensi bisa berbeda per jenjang** - disimpan di `jenjangs.age_grouping_reference_date`
-   Tanggal referensi default: 2026-04-01 (bisa diubah per jenjang)
-   Setiap jenjang bisa punya tanggal referensi sendiri untuk fleksibilitas

### 6.2 Performa

-   Untuk bulk generate, pertimbangkan batch processing jika data banyak (>1000 records)
-   Gunakan index pada kolom `age_group` di tabel `user_age_groups` untuk query yang lebih cepat
-   Eager load relationship `userAgeGroup` saat query users untuk menghindari N+1 query
-   Cache bisa ditambahkan jika diperlukan

### 6.3 Extensibility

-   ✅ Struktur menggunakan tabel `age_group_configs`, jadi sangat fleksibel
-   Setiap jenjang bisa punya konfigurasi kelompok usia yang berbeda
-   Admin bisa manage config tanpa perlu ubah code
-   Mudah ditambahkan jenjang baru dengan aturan berbeda

### 6.4 Backward Compatibility

-   ✅ **Tidak mengubah struktur tabel `users`** - menggunakan tabel pivot `user_age_groups`
-   Fitur off by default, jadi tidak akan affect jenjang yang tidak diaktifkan
-   Data existing tidak terpengaruh karena menggunakan tabel terpisah

---

## 7. SEEDER DATA AWAL

### 7.1 Seeder untuk Age Group Config PAUD

**File:** `database/seeders/AgeGroupConfigSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\AgeGroupConfig;
use App\Models\Jenjang;
use Illuminate\Database\Seeder;

class AgeGroupConfigSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Cari jenjang PAUD (sesuaikan dengan data yang ada)
        $paudJenjangs = Jenjang::whereHas('jenjangKategori', function($query) {
            $query->where('kategori', 'like', '%PAUD%');
        })->get();

        foreach ($paudJenjangs as $jenjang) {
            // KB: 2 - 3 tahun 11 bulan (24 - 47 bulan)
            AgeGroupConfig::firstOrCreate(
                [
                    'jenjang_id' => $jenjang->id,
                    'group_name' => 'KB',
                ],
                [
                    'min_age_months' => 24,
                    'max_age_months' => 47,
                    'order' => 1,
                    'is_active' => true,
                ]
            );

            // TK A: 4 - 4 tahun 11 bulan (48 - 59 bulan)
            AgeGroupConfig::firstOrCreate(
                [
                    'jenjang_id' => $jenjang->id,
                    'group_name' => 'TK A',
                ],
                [
                    'min_age_months' => 48,
                    'max_age_months' => 59,
                    'order' => 2,
                    'is_active' => true,
                ]
            );

            // TK B: 5 - 6 tahun (60 - 72 bulan)
            AgeGroupConfig::firstOrCreate(
                [
                    'jenjang_id' => $jenjang->id,
                    'group_name' => 'TK B',
                ],
                [
                    'min_age_months' => 60,
                    'max_age_months' => 72,
                    'order' => 3,
                    'is_active' => true,
                ]
            );
        }
    }
}
```

**Cara menggunakan:**

```bash
php artisan db:seed --class=AgeGroupConfigSeeder
```

---

## 8. ESTIMASI WAKTU

-   **Database & Model**: 2-3 jam (termasuk tabel config)
-   **Service Layer**: 2-3 jam (update logic untuk baca dari config)
-   **Controller Updates**: 3-4 jam (termasuk AgeGroupConfigController)
-   **View Updates**: 3-4 jam (termasuk view manage config)
-   **Seeder**: 1 jam
-   **Testing**: 3-4 jam
-   **Total**: ~14-19 jam (2-2.5 hari kerja)

---

## 9. NEXT STEPS SETELAH IMPLEMENTASI

1. **Monitoring**: Monitor log untuk error saat calculate age group
2. **Reporting**: Buat report/laporan berdasarkan age_group jika diperlukan
3. **Validation**: Tambah validasi di frontend untuk range usia yang valid
4. **Notification**: Notifikasi ke user jika age_group berubah setelah update tanggal lahir (opsional)
5. **Export**: Tambah kolom age_group di export data santri (opsional)

---

**Dokumen ini dibuat untuk panduan implementasi fitur pengelompokan usia.**
**Update dokumen ini jika ada perubahan requirement atau implementasi.**
