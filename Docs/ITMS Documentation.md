# ITMS Documentation

ITMS adalah aplikasi pengelolaan task ala Jira untuk tim kecil. Setiap tim punya **project**, setiap project punya **board kanban** dan **backlog**, dan setiap task bisa diberi tipe, prioritas, assignee, tenggat, serta komentar.

Dokumen ini ditujukan untuk developer yang akan menjalankan atau mengembangkan aplikasi ini.

## Daftar isi

1. [Teknologi](#1-teknologi)
2. [Menjalankan aplikasi](#2-menjalankan-aplikasi)
3. [Fitur](#3-fitur)
4. [Hak akses](#4-hak-akses)
5. [Struktur folder](#5-struktur-folder)
6. [Database](#6-database)
7. [Daftar rute](#7-daftar-rute)
8. [Cara kerja bagian penting](#8-cara-kerja-bagian-penting)
9. [Testing](#9-testing)
10. [Mengubah tampilan](#10-mengubah-tampilan)
11. [Masalah yang sering muncul](#11-masalah-yang-sering-muncul)
12. [Yang belum ada](#12-yang-belum-ada)

---

## 1. Teknologi

| Bagian | Yang dipakai |
|---|---|
| Backend | Laravel 12 (saat ini 12.75), PHP 8.2 |
| Database | PostgreSQL 18 |
| Tampilan | Blade + Bootstrap 5.3, Bootstrap Icons, font Inter |
| Drag & drop board | SortableJS |
| Notifikasi (pesan berhasil/gagal) | SweetAlert2 |
| Build CSS/JS | Vite 7 (Node.js) |
| Test | PHPUnit (feature test Laravel) |

Proyek ini awalnya diminta dengan Laravel 11. Laravel 11 sudah tidak mendapat update keamanan sejak Maret 2026, dan versi terakhirnya punya 27 celah keamanan yang tidak akan diperbaiki, jadi dipakai Laravel 12. Struktur folder dan cara kerjanya hampir sama dengan Laravel 11.

## 2. Menjalankan aplikasi

### Kebutuhan

- PHP 8.2 atau lebih baru, dengan ekstensi `pdo_pgsql` dan `zip` aktif. PHP 8.2 dari Laragon ada di `C:\laragon\bin\php\php-8.2.35`.
- Composer. Laragon menyediakannya di `C:\laragon\bin\composer\composer.phar`.
- Node.js dan npm.
- PostgreSQL. Di komputer pengembangan dipakai PostgreSQL 18 di port 5432.

### Langkah pertama kali

```powershell
cd C:\laragon\www\itms

composer install          # atau: php C:\laragon\bin\composer\composer.phar install
npm install

copy .env.example .env     # lewati kalau .env sudah ada
php artisan key:generate
```

Atur bagian database di `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=db_itms
DB_USERNAME=postgres
DB_PASSWORD=password_postgres_anda
```

Buat database kosong `db_itms` di PostgreSQL (misalnya lewat DBeaver), lalu isi tabelnya dengan **salah satu** cara berikut:

- **Lewat Laravel (disarankan):**
  ```powershell
  php artisan migrate --seed
  ```
- **Lewat file SQL:** jalankan [database/db_itms.sql](../database/db_itms.sql) di DBeaver saat tersambung ke database `db_itms`, dengan *Execute SQL Script* (`Alt+X`). File ini menghapus lalu membuat ulang semua tabel, dan hanya mengisi satu akun superadmin (tanpa data contoh). **Jangan jalankan ke database yang sudah berisi data**, karena semua isinya akan hilang.
- **Lewat pgAdmin (Restore):** klik kanan database `db_itms` yang masih kosong → **Restore...** → pilih [database/db_itms.backup](../database/db_itms.backup). Isinya sama dengan `db_itms.sql`, tapi dalam format Custom pg_dump. File ini dibuat dengan PostgreSQL 18, jadi pgAdmin yang memakai PostgreSQL versi lebih lama tidak bisa membukanya; untuk versi lama, pakai `db_itms.sql`.

Build CSS/JS, lalu nyalakan server:

```powershell
npm run build
php artisan serve --port=8010
```

Buka **http://127.0.0.1:8010**.

Port 8010 dipakai karena port 8000 di komputer pengembangan sudah dipakai proyek lain. Port lain yang masih kosong juga boleh dipakai. Kalau port-nya diganti, sesuaikan juga `APP_URL` di `.env`.

### Akun demo

Kedua cara mengisi database menghasilkan akun yang **berbeda**. Login bisa memakai email **atau** username.

**File SQL** ([database/db_itms.sql](../database/db_itms.sql)): hanya satu akun, tanpa project atau task.

| Nama | Username | Email | Role | Password awal |
|---|---|---|---|---|
| Ali Akbar | `ali` | ali@pgk.local | Superadmin | `password` |

Tidak ada pendaftaran mandiri: akun pengguna lain dibuat Ali lewat menu **Kelola user → Tambah user**, lalu project dibuat dari aplikasi.

**`php artisan migrate --seed`**: empat akun demo, satu untuk setiap role.

| Nama | Username | Email | Role | Password |
|---|---|---|---|---|
| Administrator | `admin` | admin@example.com | Superadmin | `password` |
| Demo User | `demo` | demo@example.com | Supervisor | `password` |
| Budi Santoso | `budi` | budi@example.com | Manager | `password` |
| Rina Wijaya | `rina` | rina@example.com | Staff | `password` |

Demo User (pemilik) dan Rina adalah anggota project **Website Toko Online**. Administrator dan Budi bukan anggota, tapi tetap bisa membuka dan mengelola project itu.

> Ganti password awal ini sebelum aplikasi dipakai sungguhan, lewat menu user di kiri bawah → **Ubah password**.

### Superadmin pertama

Aplikasi ini tidak punya halaman daftar. Di instalasi baru tanpa data contoh, buat superadmin pertama dari terminal (isian yang tidak diberikan akan ditanyakan):

```powershell
php artisan user:create --name="Ali Akbar" --username=ali --email=ali@pgk.local --role=superadmin
```

Untuk mengubah role user yang sudah ada lewat terminal:

```powershell
php artisan user:role <email-atau-username> superadmin
```

Setelah itu, user lain dibuat dan role-nya diatur dari halaman **Kelola user** di aplikasi.

## 3. Fitur

- **Akun**: masuk dan keluar. Login memakai satu isian yang menerima email atau username. Tidak ada pendaftaran mandiri; akun dibuat oleh superadmin.
- **Ubah password**: setiap user (semua role) bisa mengganti password-nya sendiri lewat menu user di kiri bawah sidebar (ikon ⋮) → **Ubah password**. Wajib memasukkan password saat ini; password baru minimal 8 karakter, diulang dua kali, dan harus berbeda dari yang lama. Setelah diganti, "Ingat saya" di browser lain tidak berlaku lagi. User yang lupa password-nya meminta superadmin menggantinya lewat **Kelola user → Edit**.
- **Role**: setiap user punya satu role (Superadmin, Manager, Supervisor, atau Staff) yang menentukan hak aksesnya. Lihat [bagian 4](#4-hak-akses).
- **Kelola user** (khusus superadmin): tambah user baru (nama, username, email, role, password), edit user (termasuk ganti password; kosongkan jika tidak diganti), hapus user, daftar semua user dengan pencarian dan filter role, ringkasan jumlah user per role, dan pengubahan role langsung dari tabel.
- **Kode kategori** (khusus superadmin, menu di sidebar): daftar kode kategori project, misalnya `NET` = Networking, `DEV` = Developing. Tambah, ubah, dan hapus kode (kode yang masih dipakai project tidak bisa dihapus). Kode berisi 2–6 huruf tanpa angka.
- **Project**
  - Punya nama, deskripsi, dan **kode**. Saat membuat project, kode kategori dipilih dari dropdown (isi tabel `category_code`), lalu kode project dibuat otomatis: kode kategori + nomor urut, misalnya `NET1`, `NET2`, `DEV1`. Form menampilkan kode yang akan didapat sebelum disimpan. Di tab **Pengaturan**, pemilik project (atau superadmin) bisa mengganti kode kategori, juga hanya dari dropdown; kode project lalu dibuat ulang dengan nomor urut berikutnya (misalnya `AO` → `NET3`) dan semua nomor task ikut berubah (`NET3-1`, ...). Form menampilkan kode barunya dan meminta konfirmasi, karena link lama ke project itu tidak berlaku lagi dan sebutan seperti "AO-3" di komentar/catatan tidak ikut berubah. Menyimpan tanpa mengganti kategori tidak mengubah kode. Mengubah isi tabel kode kategori tidak mengubah kode project yang sudah ada. Project lama (dibuat sebelum ada kode kategori) tetap memakai kodenya sampai diberi kategori.
  - Task diberi nomor berurutan dengan awalan kode: `NET1-1`, `NET1-2`, dan seterusnya. Nomor yang sudah dipakai tidak pernah dipakai ulang, walaupun task-nya dihapus.
  - Anggota ditambahkan dari tab Pengaturan: ketik nama, username, atau email, lalu pilih dari daftar saran yang muncul (hanya user yang belum menjadi anggota). Di daftar anggota dan saran ini, superadmin ditampilkan sebagai Staff (tampilan saja, hak aksesnya tetap). Siapa yang boleh mengelola anggota, mengubah, atau menghapus project dijelaskan di [bagian 4](#4-hak-akses).
  - Halaman **Semua project** bisa difilter: cari nama atau kode, pemilik, progres (masih ada task terbuka / semua task selesai / belum ada task), dan keanggotaan (Project saya / Project lain; khusus Superadmin, Manager, dan Supervisor).
- **Board kanban**
  - Lima kolom: To Do, In Progress, In Review, Done, dan Take Out. **Take Out** untuk task yang dibatalkan: tidak dihitung sebagai task terbuka atau terlambat, dan tidak ikut dalam persentase progres project.
  - Kartu bisa digeser ke kolom lain atau diurutkan ulang. Perubahan langsung tersimpan.
  - Garis warna di tepi kiri kartu menunjukkan prioritas. Tenggat yang sudah lewat ditandai merah; di kolom Done tanggal tenggat tidak ditampilkan (tetap ada di detail task dan Backlog).
  - Task yang sudah Done diberi centang hijau di samping kodenya (juga di Backlog). Kode task Take Out dicoret.
- **Backlog**: tabel semua task, nomor terbaru di atas (apa pun statusnya). Tersedia pencarian (judul, deskripsi, atau nomor seperti `NET1-12`), filter status/tipe/prioritas/assignee (task ikut tampil jika orang itu salah satu assignee-nya), dan pembagian halaman per 25 task.
  - Filter dibuka lewat tombol **Filter** yang memunculkan popup, sama seperti halaman Semua project. Filter yang aktif tampil sebagai chip di samping tombol; klik chip untuk menghapus filter itu saja, atau **Reset semua**. Board memakai popup yang sama, tanpa filter status (status sudah terlihat dari kolom).
- **Task**
  - Tipe: Task, Bug, Submission, atau Request User.
  - Prioritas: Lowest, Low, Medium, High, atau Highest.
  - Assignee bisa **lebih dari satu**. Di form task, centang anggota project yang mengerjakannya (kosongkan semua jika belum di-assign). Di board tampil sebagai avatar bertumpuk (maksimal 3, sisanya `+N`).
  - Juga punya reporter, tenggat, deskripsi, dan komentar.
  - **Catatan**: satu catatan bersama per task, tampil di samping komentar di halaman detail task. Komentar untuk diskusi, catatan untuk info yang terus diperbarui (progres, kendala, link penting). Bisa diubah oleh siapa saja yang boleh mengedit task; nama dan waktu perubahan terakhir ditampilkan.
  - **Riwayat catatan**: setiap kali catatan disimpan (dan isinya berubah), tercatat siapa yang mengubah, kapan, dan baris mana yang ditambah (hijau, `+`) atau dihapus (merah dicoret, `-`) dibanding versi sebelumnya. Baris yang diedit tampil sebagai satu baris dihapus lalu satu baris ditambah. Halaman task menampilkan 10 perubahan terakhir.
- **Urutan daftar**: yang terbaru dibuat selalu paling atas: project (sidebar, Semua project, dashboard), task (dashboard, backlog, kartu baru di board), komentar, riwayat catatan, user, anggota di Pengaturan, dan kode kategori. Kartu board yang digeser manual tetap di posisinya. Pilihan di form dan filter (assignee, pemilik, kode kategori) tetap urut abjad.
- **Dashboard**:
  - sapaan "Halo, {nama}" disertai role user (Superadmin/Manager/Supervisor/Staff);
  - statistik: task terbuka, lewat tenggat, selesai minggu ini, dan jumlah project;
  - daftar task terbuka yang ditugaskan ke saya, lengkap dengan tanggal dibuat (tidak tampil untuk Manager). Dimuat 10 task dulu; tinggi card dibatasi (`.task-scroll` di app.css) dan 10 berikutnya dimuat otomatis saat isi card digulir ke bawah. Tombol **Terbaru** / **Terlama** mengatur urutannya menurut waktu dibuat (`?sort=oldest` untuk terlama; bawaan: terbaru);
  - progres setiap project (untuk Manager tampil selebar halaman, tersusun beberapa kolom).

## 4. Hak akses

Hak akses ditentukan oleh dua hal: **role** user dan **keanggotaan** di project.

### Role

| Aksi | Superadmin | Manager | Supervisor | Staff |
|---|---|---|---|---|
| Tambah user, kelola user, dan ubah role | ✅ | ❌ | ❌ | ❌ |
| Melihat board, backlog, dan task | semua project | semua project | semua project | project yang diikuti |
| Menulis komentar | semua project | semua project | semua project | project yang diikuti |
| Mengubah catatan task | semua project | semua project | semua project | project yang diikuti |
| Membuat project | ✅ | ✅ | ✅ | ✅ |
| Membuat dan mengubah task | semua project | semua project | semua project | project yang diikuti |
| Memindah task / mengubah status (drag & drop) | semua task | hanya task yang ia buat atau yang ia termasuk assignee-nya | semua task | hanya task yang ia buat atau yang ia termasuk assignee-nya |
| Menambah/mengeluarkan anggota | semua project | semua project | semua project | project miliknya |
| Menghapus task | semua project | semua project | semua project | ❌ |
| Mengubah nama dan deskripsi project | semua project | project miliknya | project miliknya | project miliknya |
| Menghapus project | semua project | semua project | semua project | project miliknya |

Ringkasnya:
- **Manager** dan **Supervisor** bekerja di semua project walaupun bukan anggota: membuat dan mengedit task, mengelola anggota, menghapus task dan project, serta berkomentar. Bedanya, Manager hanya bisa menggeser task yang ia buat atau yang di-assign kepadanya, sedangkan Supervisor bisa menggeser semua task.
- Di sidebar, Manager melihat **semua project**. Supervisor melihat dua bagian: **Project lain** (project yang tidak ia ikuti, tetap bisa dibuka dan dikelola) di atas **Project saya**. Role lain hanya melihat project yang ia ikuti.
- **Staff** hanya melihat project yang ia ikuti, dan bisa membuat project sendiri.

### Pemilik project

Pembuat project otomatis menjadi **pemiliknya**. Pemilik boleh:
- mengubah nama dan deskripsi project (selain pemilik, hanya superadmin yang boleh);
- menghapus project (Manager, Supervisor, dan Superadmin juga boleh menghapus project mana pun);
- mengelola anggota project-nya;
- menghapus komentar siapa pun di project-nya.

Menghapus task hanya untuk Manager, Supervisor, dan Superadmin, termasuk di project milik Staff.

Komentar boleh dihapus oleh penulisnya, pemilik project, Manager, Supervisor, dan Superadmin.

### Aturan lain

- Tidak ada halaman daftar (`/register` tidak ada). Hanya superadmin yang bisa membuat akun baru, dan role dipilih saat membuat akun.
- Superadmin tidak bisa mengubah role-nya sendiri, supaya tidak terkunci keluar dari halaman Kelola user.
- Superadmin tidak bisa menghapus akunnya sendiri.
- User yang masih menjadi pemilik project tidak bisa dihapus. Hapus project-nya dulu, supaya project tidak ikut terhapus tanpa sengaja.
- Saat user dihapus: ia keluar dari semua project, dilepas dari semua task yang ditugaskan kepadanya (assignee lain di task itu tetap), dan task yang ia laporkan serta komentarnya tetap ada dengan nama "User dihapus".
- Task hanya bisa di-assign ke anggota project tersebut (satu atau beberapa orang).
- Pemilik project tidak bisa dikeluarkan.
- Anggota yang dikeluarkan otomatis dilepas dari semua task yang ditugaskan kepadanya di project itu.
- Tombol yang tidak boleh dipakai (misalnya "Buat project" untuk staff, atau "Hapus task") disembunyikan. Kalau URL-nya tetap dibuka langsung, server menolak dengan 403.

### Letak aturannya di kode

- Daftar role: [app/Enums/UserRole.php](../app/Enums/UserRole.php).
- Aturan per aksi: [app/Policies](../app/Policies), yaitu `ProjectPolicy`, `TaskPolicy`, dan `CommentPolicy`.
- Superadmin diloloskan untuk semua aksi lewat `Gate::before`, dan akses halaman Kelola user diatur lewat gate `manage-users`. Keduanya ada di [AppServiceProvider](../app/Providers/AppServiceProvider.php).
- Rute di dalam `/projects/{project}` dijaga middleware `can:view,project` di [routes/web.php](../routes/web.php).

## 5. Struktur folder

Hanya file yang dibuat atau diubah untuk aplikasi ini. Sisanya bawaan Laravel.

```
app/
  Console/Commands/CreateUser.php    perintah: php artisan user:create
  Console/Commands/SetUserRole.php   perintah: php artisan user:role
  Enums/                 UserRole, TaskStatus, TaskPriority, TaskType (label, warna, ikon)
  Http/
    Controllers/
      Admin/UserController.php  halaman Kelola user: tambah, edit, hapus, ubah role (superadmin)
      Admin/CategoryCodeController.php  halaman Kode kategori: tambah, ubah, hapus (superadmin)
      Auth/AuthController.php   login (email/username), logout
      Auth/PasswordController.php  ubah password sendiri (semua user)
      DashboardController.php    halaman dashboard + statistik
      ProjectController.php      CRUD project + kelola anggota
      TaskController.php         board, backlog, CRUD task, drag & drop (move)
      CommentController.php      tambah/hapus komentar
    Requests/TaskRequest.php     validasi form task
    Requests/StoreUserRequest.php  validasi form tambah user
    Requests/UpdateUserRequest.php validasi form edit user
  Models/                User, Project, CategoryCode (kode kategori), Task, TaskNoteRevision (riwayat catatan), Comment
  Support/LineDiff.php   membandingkan dua versi catatan baris per baris (riwayat catatan)
  Policies/              ProjectPolicy, TaskPolicy, CommentPolicy
  Providers/AppServiceProvider.php   superadmin (Gate::before), gate manage-users,
                                     paginasi Bootstrap, data project untuk sidebar

database/
  migrations/            tabel projects, project_user, tasks, comments, kolom username & role,
                         riwayat task/komentar tetap ada saat user dihapus, task_user (multi-assignee),
                         catatan + riwayatnya, category_code (kode kategori project),
                         pengurutan sekali jalan kartu To Do (terbaru di atas)
  seeders/DatabaseSeeder.php   data contoh
  db_itms.sql            struktur tabel + akun superadmin + contoh kode kategori (NET, DEV) dalam format PostgreSQL
  db_itms.backup         isi yang sama dengan db_itms.sql, format Custom untuk Restore di pgAdmin
  backup-db.ps1          membuat ulang db_itms.backup dari db_itms.sql

resources/
  css/app.css            tema (warna, sidebar, board, kartu, halaman login)
  js/app.js              inisialisasi Bootstrap, konfirmasi hapus, notifikasi
  js/board.js            drag & drop board (SortableJS)
  js/flash.js            pesan berhasil/gagal (session flash) sebagai popup SweetAlert2: berhasil = toast di atas tengah (menutup sendiri), gagal = dialog di tengah layar
  js/load-more.js        memuat 10 task berikutnya di dashboard saat scroll (infinite scroll)
  js/member-picker.js    saran user saat mengetik di "Tambah anggota"
  views/
    layouts/app.blade.php     layout utama dengan sidebar
    layouts/guest.blade.php   layout halaman login
    admin/users/index.blade.php   halaman Kelola user
    admin/users/create.blade.php  form tambah user
    admin/users/edit.blade.php    form edit user + hapus user
    admin/category-codes/index.blade.php  halaman Kode kategori (tambah + ubah langsung di tabel)
    auth/                     login, ubah password
    dashboard.blade.php
    projects/                 index, create, edit (pengaturan), board
    tasks/                    index (backlog), create, edit, show, _form
    partials/                 komponen kecil: avatar, avatar assignee bertumpuk, badge (status/prioritas/role), header project, filter,
                              pesan berhasil/gagal (flash), baris task di dashboard (my-task-rows)

routes/web.php           semua rute aplikasi
tests/Feature/           TasklistTest.php (fitur utama), RolesTest.php (role & hak akses)
Docs/                    dokumentasi ini
```

## 6. Database

### Relasi

```
users ──< project_user >── projects ──< tasks ──< comments
  │                           │           │  │
  └── owner_id ───────────────┘           │  └── reporter_id ──> users (kosong jika user dihapus)
                                          └──< task_user >── users (assignee, boleh lebih dari satu atau tidak ada)
```

- Satu user bisa menjadi anggota banyak project lewat tabel `project_user`. Pemilik project juga tercatat sebagai anggota.
- Setiap project boleh punya satu kode kategori (`projects.category_code_id` → `category_code`); satu kode bisa dipakai banyak project.
- Menghapus project ikut menghapus task dan komentarnya.
- Menghapus user menghapus baris `task_user` miliknya, mengosongkan `reporter_id` dan `comments.user_id` miliknya (task dan komentar tetap ada, ditampilkan sebagai "User dihapus"), dan menghapus keanggotaannya di `project_user`. Project yang ia miliki ikut terhapus (`owner_id` cascade), karena itu aplikasi menolak menghapus user yang masih memiliki project.

### Tabel aplikasi

**users** (bawaan Laravel, ditambah `username` dan `role`)

| Kolom | Keterangan |
|---|---|
| `username` | Unik, 3–30 karakter, disimpan huruf kecil (huruf, angka, `.`, `_`) |
| `role` | `superadmin` / `manager` / `supervisor` / `staff` (bawaan: `staff`) |
| `email` | Unik |
| `password` | Hash bcrypt |

**projects**

| Kolom | Keterangan |
|---|---|
| `name` | Nama project |
| `key` | Kode unik, misalnya `NET1` (kode kategori + nomor urut); dipakai di URL dan nomor task |
| `category_code_id` | Kode kategori (→ category_code); kosong untuk project lama. Kode yang masih dipakai tidak bisa dihapus |
| `description` | Opsional |
| `owner_id` | Pemilik (→ users) |
| `task_counter` | Nomor task terakhir yang pernah dibuat |

**category_code** (kode kategori project): `id`, `code` (unik, 2–6 huruf, misalnya `NET`), `full_code` (nama lengkap, misalnya `Networking`).

**project_user**: `project_id`, `user_id` (pasangan unik).

**tasks**

| Kolom | Keterangan |
|---|---|
| `project_id` | → projects |
| `number` | Nomor task di project itu (unik per project) |
| `title`, `description` | Judul dan deskripsi |
| `notes` | Catatan bersama task, opsional |
| `notes_updated_by`, `notes_updated_at` | Siapa (→ users, kosong jika user dihapus) dan kapan catatan terakhir diubah |
| `type` | `task` / `bug` / `story` (tampil sebagai Submission) / `user_request` |
| `priority` | `lowest` / `low` / `medium` / `high` / `highest` |
| `status` | `todo` / `in_progress` / `in_review` / `done` / `take_out` (dibatalkan) |
| `reporter_id` | → users, pembuat task (kosong jika user-nya dihapus) |
| `due_date` | Tenggat, opsional |
| `position` | Urutan kartu di dalam kolom board (terkecil di atas, boleh negatif; task baru mendapat nilai terkecil - 1) |

**task_user** (assignee task): `task_id`, `user_id` (pasangan unik). Satu task bisa punya banyak baris; tanpa baris berarti belum di-assign. Ikut terhapus jika task atau user-nya dihapus.

**task_note_revisions** (riwayat catatan): `task_id`, `user_id` (yang menyimpan; kosong jika user-nya dihapus), `body` (isi lengkap catatan setelah disimpan; kosong jika catatan dikosongkan), `created_at`. Perbedaan antarversi dihitung saat halaman dibuka oleh [app/Support/LineDiff.php](../app/Support/LineDiff.php), tidak disimpan.

**comments**: `task_id`, `user_id` (kosong jika user-nya dihapus), `body`.

Tabel `sessions`, `cache`, `jobs`, `failed_jobs`, dan `password_reset_tokens` adalah bawaan Laravel.

### Mengubah struktur tabel

Selalu lewat **migration baru**, jangan mengedit migration lama yang sudah dijalankan:

```powershell
php artisan make:migration add_xxx_to_tasks_table
php artisan migrate
```

Setelah itu perbarui juga `database/db_itms.sql`, karena file itu tidak ikut berubah otomatis. Lalu buat ulang `database/db_itms.backup` dari file SQL tersebut (password PostgreSQL akan ditanyakan):

```powershell
powershell -ExecutionPolicy Bypass -File database\backup-db.ps1
```

## 7. Daftar rute

Semua rute selain login wajib login. Rute di dalam `/projects/{project}` hanya untuk anggota project, ditambah Manager, Supervisor, dan Superadmin.

| Method | URL | Fungsi |
|---|---|---|
| GET/POST | `/login` | Form dan proses login |
| POST | `/logout` | Keluar |
| GET/PUT | `/password` | Form dan simpan ubah password sendiri (dibatasi 6 kali per menit) |
| GET | `/` | Dashboard |
| GET | `/dashboard/tasks` | 10 task berikutnya untuk daftar "Ditugaskan ke saya" (JSON, dipanggil saat scroll) |
| GET | `/users` | Kelola user (superadmin) |
| GET | `/users/create` | Form tambah user (superadmin) |
| POST | `/users` | Simpan user baru (superadmin) |
| GET | `/users/{id}/edit` | Form edit user (superadmin) |
| PUT | `/users/{id}` | Simpan perubahan user (superadmin) |
| DELETE | `/users/{id}` | Hapus user (superadmin) |
| PATCH | `/users/{id}/role` | Ubah role user (superadmin) |
| GET/POST | `/category-codes` | Daftar dan tambah kode kategori (superadmin) |
| PUT/DELETE | `/category-codes/{id}` | Ubah dan hapus kode kategori (superadmin) |
| GET | `/projects` | Daftar project |
| GET/POST | `/projects/create`, `/projects` | Buat project |
| GET | `/projects/{key}` | Diarahkan ke board |
| GET/PUT/DELETE | `/projects/{key}/settings`, `/projects/{key}` | Pengaturan, simpan, hapus project |
| POST/DELETE | `/projects/{key}/members`, `/projects/{key}/members/{user}` | Tambah/keluarkan anggota |
| GET | `/projects/{key}/board` | Board kanban |
| GET | `/projects/{key}/tasks` | Backlog |
| GET/POST | `/projects/{key}/tasks/create`, `/projects/{key}/tasks` | Buat task |
| GET | `/projects/{key}/tasks/{nomor}` | Detail task |
| GET/PUT/DELETE | `/projects/{key}/tasks/{nomor}/edit`, `/projects/{key}/tasks/{nomor}` | Edit, simpan, hapus task |
| PATCH | `/projects/{key}/tasks/{nomor}/move` | Dipanggil oleh drag & drop board (JSON) |
| PUT | `/projects/{key}/tasks/{nomor}/notes` | Simpan catatan task |
| POST/DELETE | `/projects/{key}/tasks/{nomor}/comments[/{id}]` | Tambah/hapus komentar |

URL memakai **kode project** dan **nomor task**, misalnya `/projects/NET1/tasks/4` untuk task `NET1-4`. Task selalu dicari di dalam project yang ada di URL (*scoped binding*), jadi `/projects/AAA/tasks/1` tidak akan pernah membuka task milik project lain.

Daftar lengkap: `php artisan route:list --except-vendor`.

## 8. Cara kerja bagian penting

### Nomor task

`Project::createTask()` di [app/Models/Project.php](../app/Models/Project.php) mengunci baris project (`lockForUpdate`) di dalam transaksi, menaikkan `task_counter`, lalu memakai angka itu sebagai nomor task. Dengan begitu, dua orang yang membuat task bersamaan tidak akan mendapat nomor yang sama, dan nomor yang sudah dipakai tidak pernah muncul lagi.

### Kode project

`ProjectController@store` mengunci baris kode kategori yang dipilih (`lockForUpdate`), lalu `CategoryCode::nextProjectKey()` di [app/Models/CategoryCode.php](../app/Models/CategoryCode.php) mencari kode project `NET` + angka yang terbesar dan menambah 1. Kalau `NET1` dan `NET3` ada, project berikutnya `NET4`. Kode kategori hanya boleh huruf supaya angka di belakangnya selalu jelas nomor urut.

### Drag & drop board

1. [resources/js/board.js](../resources/js/board.js) memasang SortableJS di kelima kolom.
2. Setelah kartu dilepas, browser mengirim `PATCH /projects/{key}/tasks/{nomor}/move` berisi `status` kolom tujuan dan `order`, yaitu urutan nomor task di kolom itu.
3. `TaskController@move` menyimpan status baru dan menulis ulang kolom `position` untuk kolom tersebut. Hanya task milik project itu yang diproses.
4. Kalau server menolak, misalnya karena koneksi putus, halaman dimuat ulang supaya tampilan kembali sesuai data.

### Login dengan email atau username

`AuthController@login` membaca satu isian `login`. Kalau isinya mengandung `@`, isian dicocokkan dengan kolom `email`; kalau tidak, dicocokkan dengan `username` setelah diubah ke huruf kecil. Percobaan login dibatasi 6 kali per menit.

### Pencarian

Pencarian memakai `whereLike`, sehingga huruf besar dan kecil tidak dibedakan, termasuk di PostgreSQL. Ketikan `12` atau `NET1-12` juga mencocokkan nomor task.

## 9. Testing

Ada 46 test fitur di dua file, ditambah unit test [tests/Unit/LineDiffTest.php](../tests/Unit/LineDiffTest.php) untuk perbandingan baris riwayat catatan (dan 1 contoh unit test bawaan Laravel):
- [tests/Feature/TasklistTest.php](../tests/Feature/TasklistTest.php): login, tidak ada halaman daftar, username, ubah password, kode kategori dan kode project, nomor task, akses anggota, multi-assignee, drag & drop, komentar, catatan dan riwayatnya, anggota, pencarian, dan dashboard.
- [tests/Feature/RolesTest.php](../tests/Feature/RolesTest.php): hak akses setiap role, halaman Kelola user, tambah, edit, dan hapus user (hanya superadmin, dengan validasi; riwayat task/komentar tetap ada), dan perintah `user:create` serta `user:role`.

```powershell
php artisan test
```

Test memakai database PostgreSQL **terpisah** bernama `tasklist_testing` (diatur di [phpunit.xml](../phpunit.xml)), yang dikosongkan setiap kali test berjalan. Database aplikasi `db_itms` tidak tersentuh. Kalau `tasklist_testing` belum ada, buat dulu database kosong dengan nama itu.

## 10. Mengubah tampilan

- Warna, ukuran, dan gaya ada di [resources/css/app.css](../resources/css/app.css). Warna utama diatur di variabel `--tl-primary` di bagian atas file.
- Ikon di tab browser (favicon) ada di [public/favicon.svg](../public/favicon.svg), sama dengan logo di sidebar. File ini tidak perlu di-build; kalau diganti, refresh dengan `Ctrl+F5` (browser sering menyimpan favicon lama).
- Setiap kali file di `resources/css` atau `resources/js` diubah, jalankan `npm run build`, lalu refresh browser dengan `Ctrl+F5`.
- Selama mengedit tampilan, `npm run dev` bisa dipakai supaya perubahan langsung terlihat tanpa build ulang. Server `php artisan serve` tetap harus berjalan di terminal lain.
- File Blade (`resources/views`) tidak perlu di-build. Cukup refresh browser.

## 11. Masalah yang sering muncul

**Halaman "Not Found" atau tidak bisa dibuka di `localhost`**
XAMPP berjalan sebagai Windows service dan memakai port 80, 443 (Apache), dan 3306 (MySQL), sehingga bentrok dengan Laragon. Aplikasi ini cukup dijalankan dengan `php artisan serve`, yang tidak memakai Apache. Kalau ingin memakai Laragon, matikan dulu service XAMPP di PowerShell (Administrator):
```powershell
Stop-Service Apache2.4, mysql
```

**`php artisan serve` berhenti sendiri**
Server ini restart otomatis setiap kali `.env` diubah, dan kadang berhenti total setelahnya. Jalankan lagi `php artisan serve --port=8010`.

**Composer gagal mengekstrak paket**
Pastikan `extension=zip` aktif di `php.ini` PHP 8.2 (`C:\laragon\bin\php\php-8.2.35\php.ini`).

**Error koneksi database `no password supplied`**
`DB_PASSWORD` di `.env` masih kosong.

**Di DBeaver muncul "there is no transaction in progress"**
Hanya peringatan karena DBeaver berjalan dalam mode auto-commit; datanya tetap tersimpan. Pastikan SQL Editor tersambung ke database `db_itms`, bukan `postgres`.

**Perubahan CSS/JS tidak muncul**
Jalankan `npm run build`, lalu refresh dengan `Ctrl+F5`.

**Error `Vite manifest not found` atau CSS lama masih tampil di server operasional**
Folder `public/build` tidak ikut git, jadi harus di-upload manual setiap kali CSS/JS berubah. Upload seluruh isinya (`manifest.json` dan folder `assets`) ke `public/build` di server, jangan sampai menjadi `public/build/build`.

## 12. Yang belum ada

Hal-hal berikut belum dibuat dan bisa menjadi pengembangan berikutnya:

- Lupa password / reset password (tabel `password_reset_tokens` sudah ada, fiturnya belum).
- Verifikasi email.
- Edit profil sendiri (nama, username, email) dan hapus akun. Ubah password sendiri sudah ada.
- Lampiran file di task.
- Riwayat perubahan task (siapa mengubah apa).
- Notifikasi (misalnya saat di-assign atau dikomentari).
- Sprint, label, dan subtask.
- Format teks (Markdown) di deskripsi dan komentar. Saat ini teks ditampilkan apa adanya.
