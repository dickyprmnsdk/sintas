# Aturan & Pola Fitur Role Administrator

Referensi desain dan fitur panel administrator, diambil dari project **SPMB** (Laravel 12 + Inertia + React/TypeScript + shadcn/ui). Gunakan sebagai blueprint saat membangun panel admin di project lain.

---

## 1. Stack & Paket Inti

| Kebutuhan | Paket / Teknologi |
|---|---|
| Backend | Laravel 12, PHP 8.2 |
| Frontend | Inertia.js v2 + React + TypeScript, Tailwind, shadcn/ui, lucide-react (ikon) |
| Role & permission | `spatie/laravel-permission` |
| Log aktivitas (audit trail) | `spatie/laravel-activitylog` |
| Route di JS | `tightenco/ziggy` → fungsi `route('nama.route')` |
| Upload / file manager | `unisharp/laravel-filemanager` |
| Data wilayah Indonesia | `vermaysha/laravel-wilayah-indonesia` |
| Multi bahasa | file `resources/lang/{id,en}/app.php` + middleware `Localization` |

---

## 2. Konsep Role (RBAC)

### 2.1 Role bawaan
Dibuat oleh `RoleSeeder`:

| Role | Fungsi |
|---|---|
| **Developer** | Untuk tim teknis (permission diatur manual) |
| **Administrator** | Super admin: **mendapat semua permission** (lihat `UserSeeder` → `syncPermissions(Permission::all())`) |
| **User** | Pengguna biasa, permission terbatas |

> Prinsip: **role tidak di-hardcode di logika aplikasi.** Yang dicek selalu **permission**, bukan nama role. Role hanyalah kumpulan permission yang bisa diatur dari UI.

### 2.2 Konvensi nama permission
Format: `{aksi}-{fitur-jamak}`

| Prefix | Aksi | Contoh |
|---|---|---|
| `r-` | Read (lihat daftar/detail, sekaligus syarat menu tampil) | `r-courses` |
| `c-` | Create | `c-courses` |
| `u-` | Update | `u-courses` |
| `d-` | Delete | `d-courses` |

Tabel `permissions` diberi 2 kolom tambahan (migration `update_table_permission_for_menu`):
- `feature` → kunci pengelompokan, disamakan dengan `menus.permission` (contoh `course`)
- `title` → label checkbox di UI (`Read`, `Create`, `Update`, `Delete`)

Permission grup menu induk cukup `r-` saja, misalnya `r-masters`, `r-finances`, `r-admissions`.

### 2.3 Tiga lapis pengecekan akses

1. **Controller (wajib, server-side)** — memakai `HasMiddleware`:
   ```php
   class CourseController extends Controller implements HasMiddleware
   {
       public static function middleware(): array
       {
           return [
               new Middleware('permission:r-courses', only: ['index', 'show']),
               new Middleware('permission:c-courses', only: ['create', 'store']),
               new Middleware('permission:u-courses', only: ['edit', 'update']),
               new Middleware('permission:d-courses', only: ['destroy', 'bulkDelete']),
           ];
       }
   }
   ```
2. **Sidebar menu** — `Menu::getMenu()` hanya menampilkan menu yang user punya `r-{permission}s`.
3. **Tombol di UI** — permission & role user dibagikan ke semua halaman lewat `HandleInertiaRequests::share()`:
   ```php
   'can'     => fn() => $request->user()?->getAllPermissions()->pluck('name')->toArray() ?? [],
   'hasRole' => fn() => $request->user()?->getRoleNames()->toArray() ?? [],
   ```
   Di React:
   ```tsx
   const { can } = usePage().props as any;
   {can.includes('c-courses') && <AddModalCourse ... />}
   {can.includes('u-courses') && <EditModalCourse ... />}
   {can.includes('d-courses') && <SingleDeleteDialog ... />}
   ```

> Lapis 2 & 3 hanya kosmetik. **Keamanan sebenarnya ada di lapis 1.**

---

## 3. Menu Dinamis (Sidebar dari Database)

Tabel `menus`:

| Kolom | Keterangan |
|---|---|
| `parent_id` | `null` = menu induk, isi id induk = submenu (2 level) |
| `title` | Label menu |
| `url` | **Nama route** (`courses.index`), dikonversi dengan `route($url)` |
| `tag` | Penanda/slug |
| `icon` | Nama ikon lucide (`LayoutGrid`, `Users`, dll.) |
| `permission` | Kunci fitur, dicocokkan ke `r-{permission}s` dan `permissions.feature` |
| `status` | `enabled` / `disabled` |
| `locale` | `id` / `en` — satu menu dibuat **dua baris**, satu per bahasa |

Alur: `Menu::getMenu()` → dibagikan sebagai prop `nav` → komponen `NavMain` merender `Collapsible` untuk menu yang punya anak, ikon diambil dinamis dari `lucide-react`.

### Struktur menu administrator

```
Beranda (Dashboard)
Data Master
 ├─ Manajemen Pengguna          (users)
 ├─ Manajemen Peran             (roles)
 ├─ Manajemen Akses             (permissions)
 ├─ Manajemen Menu              (menus)
 ├─ Manajemen Langkah           (workflows / approval)
 ├─ Manajemen Nomor Urut        (sequences)
 ├─ Manajemen Kelas             (courses)
 ├─ Manajemen Program Studi     (study-programs)
 ├─ Manajemen Fakultas          (faculties)
 ├─ Manajemen Dokumen           (documents)
 ├─ Manajemen Kategori Seleksi  (selection-categories)
 ├─ Manajemen Formulir          (formulirs)
 ├─ Manajemen Mata Pelajaran    (subjects)
 ├─ Manajemen Kategori Ujian    (category-exams)
 ├─ Manajemen UTBK              (national-exams)
 ├─ Manajemen Minat Mahasiswa   (interest-students)
 ├─ Manajemen Jenjang Pendidikan(education-degrees)
 ├─ Manajemen Institusi         (institutions)
 ├─ Manajemen Biaya Formulir    (form-fees)
 └─ Manajemen Jenis Biaya       (fee-types)
Keuangan
 ├─ Manajemen Biaya Program Studi (study-program-fees)
 └─ Manajemen Biaya Paket         (package-fees)
Admisi
 ├─ Jalur Seleksi   (selection-paths → sub-halaman prodi, dokumen, formulir)
 └─ Jadwal Seleksi  (selection-schedules)
Setups (wilayah & sekolah)
 └─ Negara, Provinsi, Kota, Kecamatan, Kelurahan, Sekolah
Log Aktivitas (activities)
Pengaturan (profil, password, tampilan, bahasa)
```

Prefix URL mengikuti grup: `/master/*`, `/finance/*`, `/admission/*`, `/setups/*`, `/activities`, `/settings/*`.

---

## 4. Desain Tampilan (UI Pattern)

### 4.1 Layout umum
- `AppLayout` = sidebar kiri (bisa collapse, state disimpan di cookie `sidebar_state`) + header berisi **breadcrumb**.
- Breadcrumb ditulis per bahasa, lalu difilter: `breadcrumbs.filter(b => b.locale === locale)`.
- Konten dibungkus kartu: `rounded-xl border border-sidebar-border/70`, padding `p-4`.
- Mendukung **dark mode** (`dark:` class) dan pilihan tampilan di Settings → Appearance.
- **Flash alert** global (`components/alert.tsx`) membaca `flash.success | error | warning` dari session, hilang otomatis setelah 5 detik.

### 4.2 Halaman daftar (index) — pola standar semua modul

```
┌──────────────────────────────────────────────────────────────┐
│ Show [10 ▾] entries          [ Cari...      ] [Hapus (n)] [+ Tambah] │
├──┬────┬──────────────┬──────────────┬────────┬──────────────┤
│☐ │ NO │ KODE ⇅       │ NAMA ⇅       │ ...    │ AKSI         │
├──┼────┼──────────────┼──────────────┼────────┼──────────────┤
│☐ │ 1  │ ...          │ ...          │ ...    │ [Edit][Hapus]│
└──┴────┴──────────────┴──────────────┴────────┴──────────────┘
                                      « 1 2 3 »  (InertiaPagination)
```

| Elemen | Komponen | Perilaku |
|---|---|---|
| Jumlah baris | `Entries` | Pilihan 5/10/25/50/100 → query `?entries=` |
| Pencarian | `SearchBar` | Query `?search=`, LIKE di beberapa kolom |
| Sorting | tombol header + ikon `ArrowUpDown` | Query `?sort=kolom&order=asc|desc`, toggle asc/desc |
| Checkbox | checkbox per baris + "pilih semua" | Mengumpulkan `selected[]` |
| Hapus massal | `BulkDeleteDialog` | Muncul hanya jika ada yang dicentang → `POST {modul}.bulk-delete` `{ids}` |
| Tambah | `AddModal...` (Dialog) | Tampil jika `can.includes('c-...')` |
| Edit | `EditModal...` (Dialog) | Tampil jika `can.includes('u-...')` |
| Hapus satu | `SingleDeleteDialog` | Konfirmasi dengan nama item, tampil jika `d-...` |
| Penomoran | prop `i` dari server | `NO = i + index + 1` (lanjut antar halaman) |
| Data kosong | kotak abu "No data available" | |

Semua parameter dipertahankan saat pindah halaman (`->appends($request->query())` dan prop `queryParams`).

### 4.3 Form: Modal vs Halaman Terpisah
- **Modal (Dialog)** → untuk master data sederhana (kelas, fakultas, menu, nomor urut, dll.). File: `index.tsx`, `add-modal.tsx`, `edit-modal.tsx`.
- **Halaman create/edit** → untuk form kompleks (Pengguna, Peran, Workflow). File: `index.tsx`, `create.tsx`, `edit.tsx`.
- Form memakai `useForm` Inertia; error validasi tampil di bawah input (`errors.field`, teks merah kecil). Grid 2 kolom di desktop (`md:grid-cols-2`), tombol **Batal** (outline) + **Simpan** (disabled saat `processing`).

### 4.4 Teks & bahasa
Semua label diambil dari `translations.app.*` (dibagikan dari `trans('app')`). Pesan backend memakai `__('app.alerts.saved', ['name' => ...])`, `__('app.validation.required', [...])`. Ganti bahasa via `/language/{locale}` (disimpan di session).

---

## 5. Daftar Fitur Administrator

### 5.1 Manajemen Pengguna (`/master/users`)
- Daftar user + cari nama/email, paginasi.
- Tambah user: nama, email (unik), password + konfirmasi, **pilih role** (multi-select).
- Edit user & ganti role, hapus satu/massal.
- Proses simpan dibungkus `DB::beginTransaction()` → `assignRole()`.

### 5.2 Manajemen Peran (`/master/roles`)
- Daftar role + cari nama.
- **Form create/edit role** = nama role + **matriks permission**:
  - Permission dikelompokkan per fitur (`Menu::with('permissions')`, relasi `menus.permission` ↔ `permissions.feature`), difilter sesuai bahasa aktif.
  - Tiap kartu fitur: ikon + nama fitur + checkbox **pilih semua per fitur**, isinya checkbox Read/Create/Update/Delete.
  - Checkbox **Pilih Semua** global di atas.
  - Layout grid 2 kolom kartu (`lg:grid-cols-2`), isi kartu 4 kolom.
- Validasi: nama unik, minimal 1 permission. Simpan pakai `syncPermissions()`.

### 5.3 Manajemen Akses / Permission (`/master/permissions`)
- CRUD permission (name, feature, title). Biasanya hanya dipakai developer saat menambah modul baru.

### 5.4 Manajemen Menu (`/master/menus`)
- CRUD menu sidebar: induk, judul, route, ikon (komponen `icon-select`), kunci permission, status aktif, bahasa.
- Admin bisa menyembunyikan menu tanpa deploy (status `disabled`).

### 5.5 Manajemen Langkah / Workflow Approval (`/master/workflows`)
Mesin persetujuan berjenjang yang bisa dipasang ke model mana pun:

| Tabel | Isi |
|---|---|
| `workflows` | nama, `model_type` (class model yang di-approve), `is_active` |
| `workflow_steps` | urutan langkah, `approval_type`: `any` (salah satu approver cukup) / `all` (semua harus setuju) |
| `workflow_step_approvers` | user yang berhak approve di langkah tsb. |
| `workflow_approvals` | status approval per record (polymorphic `model_id/model_type`, `current_step_id`, `status` pending/approved/rejected) |
| `workflow_approval_logs` | riwayat aksi (approve/reject + catatan + user) |

- Model cukup memakai trait `HasWorkflowApproval` → `initiateApproval()`, `approveWorkflow()`, `rejectWorkflow()`, `syncApprovalOnUpdate()` (reset ke langkah pertama saat data diubah).
- Endpoint: `POST /approvals/{modelType}/{modelId}/approve|reject|restart`.
- Komponen UI status: `approval-status.tsx`.

### 5.6 Manajemen Nomor Urut (`/master/sequences`)
Generator nomor dokumen otomatis:
- `module`, `prefix`, `format` (contoh `{prefix}/{year}/{month}/{seq}`), `next_number`, `increment`.
- `reset_type`: `monthly` / `yearly` / `none`, plus `segments` (JSON) untuk format yang lebih fleksibel.

### 5.7 Manajemen Kelas (`/master/courses`) — contoh modul master data dengan relasi
- **Data**: `study_program_id` (FK → program studi, cascade), `class_code` (unik, maks 20), `class_name`, `campus`, `concentration`.
- **Daftar**: kolom No, Kode Kelas ⇅, Kampus ⇅, Nama Kelas ⇅, Fakultas, Program Studi, Konsentrasi ⇅, Aksi.
  - Fakultas ditampilkan lewat eager load `with('studyProgram.faculty')` (hindari N+1).
  - Cari berdasarkan nama kelas, kode kelas, kampus.
- **Tambah/Edit**: modal; program studi dipilih lewat `Select` (data `studyPrograms` dikirim dari `index()` sekaligus agar modal tidak perlu request lagi).
- **Hapus**: satu (konfirmasi nama) atau massal.
- Semua perubahan tercatat di Log Aktivitas.

### 5.8 Master data akademik & PMB lainnya
Mengikuti pola yang sama persis dengan Manajemen Kelas:
Program Studi, Fakultas (kode, nama, dekan, NIDN/NUPTK, URL tanda tangan), Dokumen, Kategori Seleksi, Formulir, Mata Pelajaran, Kategori Ujian, UTBK, Minat Mahasiswa, Jenjang Pendidikan, Institusi, Biaya Formulir, Jenis Biaya.

### 5.9 Keuangan (`/finance`)
- Biaya Program Studi.
- Paket Pembayaran + detail paket (mendukung **cicilan/installment**). Input nominal pakai `currencyinput.tsx`.

### 5.10 Admisi (`/admission`)
- **Jalur Seleksi** dengan **sub-halaman bersarang** (nested resource):
  `/admission/selection-paths/{id}/study-programs | document-registrations | document-registration-results | form-registrations`
  → pola untuk entitas induk yang punya beberapa tab/sub-data.
- **Jadwal Seleksi** + daftar ujian per jadwal.

### 5.11 Setups (`/setups`)
Data referensi: Negara, Provinsi, Kota/Kabupaten, Kecamatan, Kelurahan/Desa, Sekolah. Ada endpoint dropdown bertingkat `/address/provinces|cities|districts|villages` untuk form alamat.

### 5.12 Log Aktivitas (`/activities`)
- Setiap model memakai trait `LogsActivity` dengan opsi standar:
  ```php
  LogOptions::defaults()
      ->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()
      ->setDescriptionForEvent(fn($e) => "Data {$e} oleh " . (Auth::user()->name ?? 'Guest'));
  ```
- Halaman daftar log terbaru (urut `id desc`), cari deskripsi, hapus satu/massal. Hanya **Read** dan **Delete** (log tidak boleh dibuat/diedit manual).

### 5.13 Pengaturan Akun (`/settings`)
Profil, ganti password, tampilan (light/dark/system), bahasa (id/en), hapus akun.

---

## 6. Pola Backend Controller (template)

```php
public function index(Request $request): Response
{
    $entries = $request->input('entries', 10);
    $search  = $request->input('search');

    $items = Model::query()
        ->with('relasi')
        ->when($search, fn($q) => $q->where('nama', 'like', "%{$search}%")
                                    ->orWhere('kode', 'like', "%{$search}%"))
        ->orderBy($sort, $order)               // lihat aturan 8.2: whitelist kolom
        ->paginate($entries)->onEachSide(0)
        ->appends($request->query());

    return Inertia::render('master/items/index', [
        'items'       => $items,
        'i'           => ($items->currentPage() - 1) * $items->perPage(),
        'entries'     => (int) $entries,
        'search'      => $search,
        'queryParams' => $request->only(['sort', 'order', 'search', 'entries']),
    ]);
}

public function store(Request $request)
{
    $data = $request->validate([...], [...pesan dari __('app.validation.*')]);
    try {
        Model::create($data);
        return redirect()->route('items.index')->with('success', __('app.alerts.saved', ['name' => $data['nama']]));
    } catch (\Throwable $th) {
        return $this->handleException($th, 'items.index');   // trait HandlesException
    }
}

public function bulkDelete(Request $request)
{
    $ids = $request->input('ids', []);
    Model::whereIn('id', $ids)->delete();
    return redirect()->route('items.index')->with('success', __('app.alerts.deleted_selected'));
}
```

Route:
```php
Route::middleware(['auth', 'verified'])->prefix('master')->group(function () {
    Route::post('items/bulk-delete', [ItemController::class, 'bulkDelete'])->name('items.bulk-delete');
    Route::resource('items', ItemController::class);
});
```
> Route `bulk-delete` **harus didaftarkan sebelum** `Route::resource` supaya tidak tertangkap sebagai `items/{item}`.

Trait `HandlesException` menyeragamkan penanganan error: log ke `laravel.log` (pesan, baris, user_id), `report()`, lalu redirect dengan flash error atau respons JSON 500.

---

## 7. Checklist Menambah Modul Baru (contoh: "Manajemen Kelas")

1. **Migration + Model** (`$fillable`, relasi, trait `LogsActivity` + `getActivitylogOptions()`).
2. **Seeder data** (opsional) untuk data awal.
3. **Permission** di `PermissionSeeder`: `r-/c-/u-/d-courses`, `feature = course`, `title = Read/Create/Update/Delete`.
4. **Menu** di `MenuSeeder`: 2 baris (id & en), `parent_id` grup induk, `url = courses.index`, `permission = course`, ikon lucide.
5. **Controller** dengan `HasMiddleware` (termasuk `bulkDelete` di middleware delete).
6. **Route** `bulk-delete` + `resource` di grup prefix yang sesuai.
7. **Halaman React**: `pages/master/courses/index.tsx`, `add-modal.tsx`, `edit-modal.tsx` (atau `create/edit.tsx` bila form kompleks).
8. **Terjemahan** di `resources/lang/id/app.php` dan `en/app.php` (judul, label kolom, judul/deskripsi modal).
9. Jalankan seeder permission → `php artisan permission:cache-reset` → centang permission baru di role **Administrator** lewat Manajemen Peran (atau re-run `UserSeeder`).
10. Uji dengan user non-admin: menu tersembunyi, tombol tersembunyi, dan akses URL langsung ditolak 403.

---

## 8. Aturan Wajib & Pelajaran dari Project Ini

Hal-hal yang ditemukan di kode SPMB dan sebaiknya **diperbaiki/dihindari** di project baru:

1. **Semua aksi harus dilindungi middleware permission, termasuk `bulkDelete`.** Di SPMB, sebagian besar controller tidak memasukkan `bulkDelete` ke middleware `d-*`, sehingga user login mana pun bisa menghapus massal lewat POST langsung. Controller di `Setups/*` dan sub-halaman `Admission/SelectionPath*` bahkan belum punya middleware permission sama sekali.
2. **Whitelist kolom sorting.** Jangan meneruskan `?sort=` mentah ke `orderBy()`:
   ```php
   $sort  = in_array($request->sort, ['id','class_code','class_name','campus']) ? $request->sort : 'id';
   $order = $request->order === 'desc' ? 'desc' : 'asc';
   ```
3. **Jangan terima nama class dari URL.** `ApprovalController` memakai `{modelType}` langsung sebagai nama class. Gunakan peta alias, misal `['selection-path' => SelectionPath::class]`, dan cek permission approver.
4. **Simpan nama permission utuh di menu.** SPMB menyusun nama dengan `'r-' . $menu->permission . 's'`, akibatnya muncul kunci aneh seperti `facultie` / `selection-categorie`. Lebih baik kolom `menus.permission` langsung berisi `faculties`.
5. **Permission di seeder harus lengkap.** Di SPMB, `*-activities` dan `*-selection-schedules` dipakai controller tetapi belum ada di `PermissionSeeder`, jadi Administrator pun ditolak sampai permission dibuat manual.
6. **Jangan hardcode kredensial asli di seeder.** Ambil dari `.env` (`ADMIN_EMAIL`, `ADMIN_PASSWORD`) atau buat password acak lalu tampilkan sekali di console.
7. **Administrator sebaiknya bypass otomatis** daripada bergantung pada `syncPermissions` ulang setiap ada modul baru:
   ```php
   // AppServiceProvider::boot()
   Gate::before(fn ($user) => $user->hasRole('Administrator') ? true : null);
   ```
8. **Validasi dulu, lalu simpan data tervalidasi** (`$data = $request->validate(...)`), bukan `$request->all()`.
9. **Jangan `throw $th` sebelum `return`** di blok catch (kode setelahnya tidak pernah jalan); pakai `handleException()`.
10. **Cegah user menghapus role/akun Administrator terakhir** dan menghapus dirinya sendiri.
11. Perbaiki typo `e.perventDefault()` di `SearchBar`; karena typo ini, pencarian saat ini jatuh ke submit form biasa (reload penuh) dan bukan navigasi Inertia.
12. Menu dua baris per bahasa membuat data dobel. Alternatif yang lebih rapi: satu baris menu + kolom `title_en` atau kunci terjemahan.
