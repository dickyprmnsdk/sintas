# Aturan Base Code

Pola dasar yang dipakai di SINTASI dan dijadikan standar untuk project berikutnya. Kalau mulai project baru, salin kerangkanya dari SINTASI lalu ikuti aturan di bawah. Bagian yang khusus untuk tugas akhir (thesis, SIAKAD Cloud, eligibility, dan sejenisnya) **tidak** ikut disalin.

> Prinsip utama: yang dicek selalu **permission**, bukan nama role. Semua teks yang terlihat pengguna lewat **translation**. Semua file upload masuk **disk private**. Server adalah satu-satunya penjaga keamanan; UI hanya menyembunyikan tombol.

---

## 1. Stack

| Kebutuhan | Paket |
|---|---|
| Backend | Laravel 13, PHP 8.4 |
| Auth | `laravel/fortify` (login pakai email **atau** username NIM/NIP) |
| Frontend | Inertia v3 + React 19 + TypeScript |
| Styling | Tailwind CSS v4 + komponen shadcn/ui (Radix) + ikon `lucide-react` |
| Toast | `sonner` |
| Role & permission | `spatie/laravel-permission` |
| Route di JS | `laravel/wayfinder` (bukan Ziggy) |
| Test | Pest 5 |
| Format & analisis | Pint, Larastan |

Jangan menambah paket tanpa alasan kuat. Fitur seperti log aktivitas, penomoran, dan workflow dibuat sendiri (lihat bagian 8), bukan pakai paket.

---

## 2. Struktur Folder

```
app/
├─ Actions/{Domain}/        aksi bisnis multi-langkah (SubmitTitle, AssignSupervisors)
├─ Concerns/                trait validasi bersama (PasswordValidationRules)
├─ Enums/                   Feature, Role, status-status (TitleCase key, value string)
├─ Http/
│  ├─ Controllers/{Area}/   Admin/, Prodi/, Dosen/, Mahasiswa/, Settings/
│  ├─ Middleware/           SetLocale, HandleInertiaRequests, EnsurePasswordIsChanged
│  └─ Requests/{Area}/      satu FormRequest per aksi (StoreXRequest, UpdateXRequest)
├─ Jobs/  Notifications/  Policies/
├─ Models/                  termasuk Role & Permission turunan Spatie
├─ Providers/               AppServiceProvider (Gate), FortifyServiceProvider
├─ Services/{Domain}/       logika yang dipakai ulang (Audit/AuditLogger, Numbering/NumberGenerator)
└─ Support/                 konstanta/helper kecil (MenuIcons)

routes/
├─ web.php                  dashboard + notifikasi, lalu require file per area
├─ admin.php  prodi.php  dosen.php  mahasiswa.php  settings.php
└─ console.php

lang/{id,en}/               pesan server: validation, auth, roles, dll. (PHP)

resources/js/
├─ app.tsx                  layout otomatis per prefix halaman
├─ actions/  routes/  wayfinder/   hasil generate Wayfinder (jangan diedit)
├─ components/              komponen aplikasi (data-table, heading, form-field, ...)
│  └─ ui/                   komponen shadcn mentah
├─ hooks/                   use-translation, use-can, use-appearance, ...
├─ lang/{id,en}/            teks UI per modul (.ts), index.ts menggabungkan
├─ layouts/                 app-layout, auth-layout, settings/layout
├─ lib/                     i18n.ts, permissions.ts, menu-icons.ts, format.ts
├─ pages/{area}/{fitur}/    index.tsx, form.tsx, show.tsx (nama folder kebab-case)
└─ types/                   global.d.ts (shared props), index.ts

database/
├─ factories/  migrations/
└─ seeders/                 RolesAndPermissionsSeeder, MenuSeeder, DatabaseSeeder, Demo*Seeder

tests/Feature/{Area}/  tests/Unit/
```

Aturan:
- Nama halaman Inertia = path file: `Inertia::render('admin/users/index')` → `resources/js/pages/admin/users/index.tsx`.
- Controller dikelompokkan per area yang sama dengan folder halaman dan file route.
- Jangan membuat folder dasar baru tanpa alasan; ikuti pola yang sudah ada.

---

## 3. Permission (Spatie)

### 3.1 Satu sumber kebenaran: `App\Enums\Feature`

Semua fitur yang dicek aksesnya didaftarkan di enum `Feature`. Nama permission dibentuk otomatis dengan format **`{aksi}-{fitur}`**:

| Aksi | Arti | Contoh |
|---|---|---|
| `r` | Read, sekaligus syarat menu tampil | `r-users` |
| `c` | Create | `c-users` |
| `u` | Update | `u-users` |
| `d` | Delete (termasuk hapus massal) | `d-users` |
| aksi khusus | Untuk keputusan bisnis | `decide-title-approvals`, `assign-supervisor-assignments`, `verify-registrations` |

```php
enum Feature: string
{
    case Users = 'users';             // value kebab-case, jamak
    case Masters = 'masters';         // menu grup cukup r-

    public function actions(): array   // aksi yang dimiliki fitur ini (default r/c/u/d)
    public function isPersonal(): bool // fitur milik pribadi (mahasiswa/dosen), tidak di-bypass admin
    public function permission(string $action = self::Read): string  // "r-users"
    public function middleware(string $action = self::Read): string  // "can:r-users"
}
```

Tabel `permissions` punya dua kolom tambahan:
- `feature` → kunci fitur (sama dengan `menus.permission`), untuk mengelompokkan checkbox di form role.
- `title` → label checkbox (`Read`, `Create`, `Update`, `Delete`, atau aksi khusus).

### 3.2 Role bawaan: `App\Enums\Role`

```php
enum Role: string
{
    case Admin = 'admin';
    // role lain sesuai project

    public function permissions(): array // izin default role ini
}
```

- Role hanya kumpulan permission. Kode aplikasi **tidak** mengecek nama role untuk akses fitur.
- Jabatan yang melekat pada data (misalnya pembimbing atau penguji) **bukan** role; dicek lewat Policy.
- Jika role dibatasi per unit (misalnya per prodi), gunakan tabel scope seperti `user_program_scopes` dan cek di Policy/query.

### 3.3 Seeder idempoten: `RolesAndPermissionsSeeder`

- Membuat semua permission dari `Feature::catalog()` dengan `firstOrCreate`.
- Role **baru** mendapat izin default; role yang **sudah ada** hanya mendapat permission yang baru dibuat, supaya perubahan dari UI tidak tertimpa.
- Selalu panggil `forgetCachedPermissions()` sebelum dan sesudah.

### 3.4 Tiga lapis pengecekan

1. **Route (wajib).** Setiap route diberi middleware dari enum:
   ```php
   Route::get('users', [UserController::class, 'index'])
       ->middleware(Feature::Users->middleware())->name('users.index');
   Route::post('users', [UserController::class, 'store'])
       ->middleware(Feature::Users->middleware(Feature::Create))->name('users.store');
   ```
   Karena aksesnya sudah dicek di route, `FormRequest::authorize()` cukup `return true;` dengan komentar *"Access is enforced by the route's permission middleware."*
2. **Policy** untuk aturan yang bergantung pada data (pemilik data, scope prodi, peserta chat).
3. **UI (kosmetik).** Permission dibagikan lewat `HandleInertiaRequests` (`auth.permissions`, `auth.roles`), lalu:
   ```tsx
   const { can } = useCan();
   {can('c-users') && <AddButton ... />}
   ```

### 3.5 Administrator

Di `AppServiceProvider::configureGates()`:
- `Gate::before` meloloskan Admin untuk **semua permission fitur**, termasuk yang ditambahkan nanti tanpa sync ulang.
- Pengecualian: fitur `isPersonal()` dan Policy tetap berlaku (admin tidak bisa membaca chat orang lain).
- Admin tetap diberi semua permission non-personal di seeder supaya form role menampilkan aksesnya dengan jujur.
- Admin terakhir tidak boleh dihapus.

### 3.6 Menambah fitur baru

1. Tambah `case` di `Feature`, atur `actions()` jika bukan CRUD penuh.
2. Tambah izin default di `Role::permissions()`.
3. Tambah baris menu di `MenuSeeder`.
4. Tambah route dengan `Feature::X->middleware(...)`.
5. Jalankan `php artisan db:seed --class=RolesAndPermissionsSeeder` dan `--class=MenuSeeder`.
6. Tulis test akses: role yang berhak bisa, role lain dapat 403.

---

## 4. Menu Dinamis (Sidebar dari Database)

Tabel `menus`: `parent_id`, `title` (id), `title_en`, `url` (**nama route**), `tag`, `icon` (nama ikon lucide), `permission` (kunci `Feature`), `is_enabled`, `sort_order`.

- Satu menu = **satu baris** dengan dua judul (id dan en), bukan dua baris.
- Maksimal 2 level. Menu induk tanpa `url` hanya menjadi grup dan cukup punya `r-`.
- Menu tampil jika user punya `r-{permission}`. Logikanya di `Menu::navigationFor($user, $locale)`, dibagikan sebagai prop `navigation`.
- Ikon yang boleh dipilih dibatasi di `App\Support\MenuIcons::NAMES` dan `resources/js/lib/menu-icons.ts`; keduanya harus sama.
- Default menu ditulis di `MenuSeeder` dengan format `[tag, judul id, judul en, nama route, ikon, Feature, children]`.
- Menu bisa dimatikan dari halaman Manajemen Menu (`is_enabled`) tanpa menghapus kode.

---

## 5. Translation (id dan en)

Bahasa default: **Indonesia (`id`)**. Bahasa kedua: **Inggris (`en`)**.

### 5.1 Alur bahasa
- Pilihan bahasa disimpan di cookie `locale`.
- Middleware `SetLocale` memasang `App::setLocale()` dari cookie, sehingga pesan validasi dan auth dari server ikut berbahasa sama.
- `HandleInertiaRequests` membagikan prop `locale`.
- Ganti bahasa lewat `updateLocale('en')` dari `use-translation`; fungsi ini menyimpan cookie lalu `router.reload()`.

### 5.2 Teks UI (frontend)
- File per modul: `resources/js/lang/{id,en}/{modul}.ts`, digabung di `index.ts`.
- `en` adalah acuan tipe; `id` diketik `typeof en`, jadi kunci yang lupa diterjemahkan langsung error saat type-check.
- Pemakaian:
  ```tsx
  const { t, translateKey } = useTranslation();
  t('admin.users.title');                  // kunci yang diketahui saat compile
  translateKey(row.status_key);            // kunci yang datang dari server
  t('common.deleted', { count: 3 });       // parameter
  ```
- Dilarang menulis teks Indonesia/Inggris langsung di JSX.

### 5.3 Teks dari server
- Pesan server di `lang/{id,en}/*.php` (validation, auth, roles, dll.), dipanggil dengan `__('roles.admin')`.
- Label atribut validasi lewat `attributes()` di FormRequest memakai `__('validation.attributes.x')`.
- Toast dan notifikasi dikirim sebagai **kunci translasi**, bukan kalimat jadi:
  ```php
  Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.userCreated']);
  ```
  `FlashAlert` di frontend menerjemahkannya.
- Breadcrumb juga berupa kunci: `breadcrumbs: [{ title: 'admin.users.title', href: ... }]`.

### 5.4 Data master dua bahasa
Kolom yang tampil di UI dan bisa diubah admin dibuat berpasangan: `title` dan `title_en`.

---

## 6. Desain Tampilan

### 6.1 Token warna
Semua warna di `resources/css/app.css` sebagai CSS variable (`:root` dan `.dark`), lalu didaftarkan di `@theme` Tailwind v4.
- Pakai class token: `bg-primary`, `text-muted-foreground`, `border-sidebar-border`, `bg-gold`. **Jangan** pakai hex atau warna Tailwind mentah (`bg-green-700`) di komponen.
- Untuk project baru cukup ganti nilai `--primary`, `--secondary`, `--accent`, `--ring`, `--sidebar-*`, `--chart-*`, dan `--gold` sesuai identitas instansi. SINTASI memakai hijau `#006837` / `#009245` dengan aksen emas `#ffd700`.
- Font: Instrument Sans. Radius dasar `--radius: 0.625rem`.
- Dark mode wajib berfungsi (`.dark`, diatur lewat Settings → Tampilan dan `use-appearance`).

### 6.2 Layout
- `app.tsx` memilih layout otomatis: `auth/*` → `AuthLayout`, `settings/*` → `AppLayout` + `SettingsLayout`, lainnya → `AppLayout`.
- `AppLayout` = sidebar kiri yang bisa di-collapse (state di cookie `sidebar_state`) + header dengan breadcrumb, bel notifikasi, dan menu user.
- Breadcrumb dan judul halaman ditentukan lewat layout props di halaman:
  ```tsx
  UsersIndex.layout = {
      breadcrumbs: [{ title: 'admin.users.title', href: UserController.index() }],
  };
  ```

### 6.3 Pola halaman
- **Daftar data**: komponen `DataTable` (`components/data-table.tsx`) dengan pencarian, pilihan "Tampilkan N data" (10/25/50/100), paginasi server, checkbox hapus massal, serta tombol `AddButton`, `EditButton`, `DeleteButton`.
- **Master kecil** (ruangan, periode, jenis dokumen): tambah/ubah lewat **modal**.
- **Data besar** (user, role, workflow): halaman `form.tsx` terpisah, dipakai untuk create dan edit.
- **Form role**: kartu per fitur dengan checkbox Read/Create/Update/Delete/aksi khusus dan "Pilih Semua".
- **Hapus**: selalu lewat `ConfirmDeleteDialog`.
- Komponen pendukung: `Heading`, `FormField`, `InputError`, `Badge`, `FlashAlert` (toast sonner).
- Komponen shadcn ditambahkan ke `components/ui/` dan tidak dimodifikasi berat; variasi dibuat di komponen aplikasi.

---

## 7. Penyimpanan File

- Semua upload disimpan di disk **`local`** (`storage/app/private`), **bukan** `public`.
- Path dikelompokkan per pemilik data:
  ```php
  $file->store("registrations/{$registration->id}", 'local');
  $file->store("theses/{$thesisId}/drafts", 'local');
  $file->store('avatars', 'local');
  ```
- Simpan di database: `*_path` (path di disk) dan `original_name` (nama asli untuk diunduh). Jangan simpan URL publik.
- File diunduh lewat **route controller** yang mengecek izin (Policy/permission) terlebih dahulu:
  ```php
  abort_unless(Storage::disk('local')->exists($doc->file_path), 404);
  return Storage::disk('local')->download($doc->file_path, $doc->original_name);
  ```
- Validasi upload di FormRequest: `mimes`, `max` (KB), dan jumlah file.
- Jika penyimpanan ke database gagal setelah file tersimpan, hapus file itu (`Storage::disk('local')->delete($path)`) di dalam blok `try/catch` atau transaksi.
- Saat file diganti (misalnya foto profil), hapus file lama setelah yang baru tersimpan.

---

## 8. Pola Backend

### 8.1 Controller
- Tipis: validasi di FormRequest, logika multi-langkah di `Actions/`, logika bersama di `Services/`.
- Return type eksplisit (`Response`, `RedirectResponse`).
- Halaman daftar memakai `ListingRequest` (`search()`, `perPage()`, `filters()`, whitelist kolom sort), lalu `->paginate()->withQueryString()->through(fn ($m) => [...])`. Kirim **array yang dipilih**, bukan model mentah.
- Operasi yang mengubah beberapa tabel dibungkus `DB::transaction()`.
- Setelah aksi, kirim `Inertia::flash('toast', ...)` lalu redirect.

### 8.2 Model & Enum
- Atribut fillable pakai attribute `#[Fillable([...])]`.
- Cast di method `casts()`, termasuk enum.
- PHPDoc `@property` lengkap dan generic relasi (`@return HasMany<Menu, $this>`).
- Status dan pilihan tetap selalu berupa **Enum** (key TitleCase, value string), dengan method `label()` yang memakai translasi.

### 8.3 Fitur administrasi bawaan
Setiap project membawa modul ini:

| Modul | Isi |
|---|---|
| Manajemen Pengguna | CRUD user, reset password menjadi password awal (`must_change_password`) |
| Manajemen Peran | CRUD role + form kartu permission |
| Manajemen Akses | CRUD permission; permission dari kode dikunci |
| Manajemen Menu | CRUD menu sidebar |
| Manajemen Langkah | Workflow persetujuan (`WorkflowEngine`) |
| Manajemen Nomor Urut | Penomoran dokumen (`NumberGenerator`, reset tahunan/bulanan) |
| Manajemen Dokumen | Jenis dokumen yang wajib diunggah |
| Log Aktivitas | `AuditLogger`: siapa melakukan apa ke data mana, beserta perubahan `from`/`to` |
| Notifikasi | Database notification, bel di header |
| Pengaturan | Profil, foto, password, tampilan (tema), bahasa |

Aturan log aktivitas: **jangan** pernah mencatat password, isi pesan, atau isi file. Cukup catat bahwa sesuatu terjadi (misalnya `password_reset: true`).

### 8.4 Auth
- Login dengan email **atau** username (NIM/NIP) lewat `Fortify::authenticateUsing`.
- Akun yang dibuat admin atau sinkronisasi mendapat password awal dan `must_change_password = true`; middleware `EnsurePasswordIsChanged` memaksa ganti password.
- Rate limit login 5 kali per menit per username + IP.
- Di production: aturan password kuat dan `DB::prohibitDestructiveCommands()`.

---

## 9. Frontend

- Route di JS selalu lewat Wayfinder:
  ```tsx
  import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
  <Link href={UserController.create()}>...</Link>
  form.submit(UserController.store());
  ```
  Jangan menulis URL manual (`'/admin/users'`).
- Alias import `@/` untuk `resources/js/`.
- Prop bersama diketik di `types/global.d.ts`.
- Hook bersama: `useTranslation`, `useCan`, `useAppearance`, `useInitials`, `useMobile`.
- Nama file kebab-case (`confirm-delete-dialog.tsx`), komponen PascalCase.

---

## 10. Seeder & Data Demo

- `DatabaseSeeder` memanggil `RolesAndPermissionsSeeder` lalu `MenuSeeder`, kemudian akun demo.
- Akun demo satu per role (`admin@{app}.test`, dan seterusnya) dengan password `password` **tanpa** wajib ganti password.
- **Semua** akun hasil seed, termasuk akun yang dibuat sinkronisasi atau impor, harus di-set ke password demo yang sama. Kalau tidak, akun yang tampil di Manajemen Pengguna tidak bisa dipakai login.
- Data demo per tahap proses ditaruh di seeder terpisah (`DemoScenarioSeeder`) dan aman dijalankan ulang.
- Data demo dan klien palsu (misalnya `FakeSevimaClient`) tidak boleh berisi data asli.

---

## 11. Test & Kualitas

- Pest, mayoritas **Feature test** per area (`tests/Feature/Admin`, `tests/Feature/Prodi`, ...).
- Helper bersama di `tests/Pest.php` (misalnya `userWithRole(Role::Admin)`).
- Wajib ada test untuk: akses per permission (bisa / 403), validasi penting, dan aturan bisnis utama.
- Pakai factory, bukan membuat model manual.
- Sebelum selesai:
  ```
  vendor/bin/pint --dirty --format agent
  php artisan test --compact
  npm run build
  ```

---

## 12. Checklist Project Baru

1. Mulai dari starter kit Laravel + React (Inertia), pasang Fortify, Spatie Permission, Wayfinder, Pest.
2. Salin dari SINTASI: `Feature`/`Role` enum (kosongkan fitur domain), `Permission`/`Role` model, migration `permissions.feature/title` dan `menus`, `RolesAndPermissionsSeeder`, `MenuSeeder`, `Gate::before` admin.
3. Salin `SetLocale`, `HandleInertiaRequests`, `lib/i18n.ts`, `hooks/use-translation.ts`, `hooks/use-can.ts`, `lib/permissions.ts`, folder `resources/js/lang/{id,en}` (hapus modul domain).
4. Salin `app.css` lalu ganti warna instansi; salin `components/data-table.tsx`, `confirm-delete-dialog.tsx`, `flash-alert.tsx`, `heading.tsx`, `form-field.tsx`, `layouts/`.
5. Salin modul administrasi bawaan (bagian 8.3) beserta test-nya.
6. Atur `.env`: `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=en`, `APP_FAKER_LOCALE=id_ID`. (SINTASI masih memakai timezone `UTC`; untuk project baru pertimbangkan `Asia/Jakarta`.)
7. Buat akun demo per role, pastikan semuanya bisa login dengan `password`.
8. Jalankan test, Pint, dan build sebelum mulai fitur domain.
