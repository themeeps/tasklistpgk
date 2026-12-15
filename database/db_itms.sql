-- =====================================================================
-- ITMS (Laravel 12) - struktur tabel + akun superadmin untuk PostgreSQL
--
-- Cara pakai di DBeaver:
--   1. Buat database kosong bernama "db_itms" (klik kanan Databases > Create New Database).
--   2. Buka SQL Editor yang tersambung ke database "db_itms".
--   3. Jalankan seluruh skrip ini dengan Execute SQL Script (Alt+X).
--
-- PERINGATAN: skrip ini menghapus lalu membuat ulang semua tabel aplikasi.
-- Akun awal: Ali Akbar (superadmin) - login "ali" atau ali@pgk.local, password "password".
--   GANTI password ini setelah login pertama.
-- =====================================================================

DROP TABLE IF EXISTS comments, task_note_revisions, task_user, tasks, project_user, projects, category_code, sessions, password_reset_tokens,
    cache, cache_locks, jobs, job_batches, failed_jobs, users, migrations CASCADE;

-- ---------------------------------------------------------------------
-- Tabel bawaan Laravel
-- ---------------------------------------------------------------------
CREATE TABLE migrations (
    id        SERIAL PRIMARY KEY,
    migration VARCHAR(255) NOT NULL,
    batch     INTEGER NOT NULL
);

CREATE TABLE users (
    id                BIGSERIAL PRIMARY KEY,
    name              VARCHAR(255) NOT NULL,
    username          VARCHAR(30) NOT NULL,   -- huruf kecil; bisa dipakai untuk login selain email
    role              VARCHAR(20) NOT NULL DEFAULT 'staff',  -- superadmin | manager | supervisor | staff
    email            VARCHAR(255) NOT NULL,
    email_verified_at TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    password          VARCHAR(255) NOT NULL,
    remember_token    VARCHAR(100) NULL,
    created_at        TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    updated_at        TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    CONSTRAINT users_email_unique UNIQUE (email),
    CONSTRAINT users_username_unique UNIQUE (username)
);
CREATE INDEX users_role_index ON users (role);

CREATE TABLE password_reset_tokens (
    email      VARCHAR(255) PRIMARY KEY,
    token      VARCHAR(255) NOT NULL,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NULL
);

CREATE TABLE sessions (
    id            VARCHAR(255) PRIMARY KEY,
    user_id       BIGINT NULL,
    ip_address    VARCHAR(45) NULL,
    user_agent    TEXT NULL,
    payload       TEXT NOT NULL,
    last_activity INTEGER NOT NULL
);
CREATE INDEX sessions_user_id_index ON sessions (user_id);
CREATE INDEX sessions_last_activity_index ON sessions (last_activity);

CREATE TABLE cache (
    key        VARCHAR(255) PRIMARY KEY,
    value      TEXT NOT NULL,
    expiration INTEGER NOT NULL
);
CREATE INDEX cache_expiration_index ON cache (expiration);

CREATE TABLE cache_locks (
    key        VARCHAR(255) PRIMARY KEY,
    owner      VARCHAR(255) NOT NULL,
    expiration INTEGER NOT NULL
);
CREATE INDEX cache_locks_expiration_index ON cache_locks (expiration);

CREATE TABLE jobs (
    id           BIGSERIAL PRIMARY KEY,
    queue        VARCHAR(255) NOT NULL,
    payload      TEXT NOT NULL,
    attempts     SMALLINT NOT NULL,
    reserved_at  INTEGER NULL,
    available_at INTEGER NOT NULL,
    created_at   INTEGER NOT NULL
);
CREATE INDEX jobs_queue_index ON jobs (queue);

CREATE TABLE job_batches (
    id             VARCHAR(255) PRIMARY KEY,
    name           VARCHAR(255) NOT NULL,
    total_jobs     INTEGER NOT NULL,
    pending_jobs   INTEGER NOT NULL,
    failed_jobs    INTEGER NOT NULL,
    failed_job_ids TEXT NOT NULL,
    options        TEXT NULL,
    cancelled_at   INTEGER NULL,
    created_at     INTEGER NOT NULL,
    finished_at    INTEGER NULL
);

CREATE TABLE failed_jobs (
    id         BIGSERIAL PRIMARY KEY,
    uuid       VARCHAR(255) NOT NULL,
    connection TEXT NOT NULL,
    queue      TEXT NOT NULL,
    payload    TEXT NOT NULL,
    exception  TEXT NOT NULL,
    failed_at  TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT failed_jobs_uuid_unique UNIQUE (uuid)
);

-- ---------------------------------------------------------------------
-- Tabel aplikasi Tasklist
-- ---------------------------------------------------------------------
-- Kode kategori project (NET = Networking, ...); kode project = kode + nomor urut (NET1, NET2, ...)
CREATE TABLE category_code (
    id        BIGSERIAL PRIMARY KEY,
    code      VARCHAR(6) NOT NULL,
    full_code VARCHAR(100) NOT NULL,
    CONSTRAINT category_code_code_unique UNIQUE (code)
);

CREATE TABLE projects (
    id           BIGSERIAL PRIMARY KEY,
    name         VARCHAR(255) NOT NULL,
    key          VARCHAR(10) NOT NULL,
    category_code_id BIGINT NULL CONSTRAINT projects_category_code_id_foreign REFERENCES category_code (id) ON DELETE RESTRICT,  -- NULL = project lama
    description  TEXT NULL,
    owner_id     BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    task_counter INTEGER NOT NULL DEFAULT 0,  -- nomor task terakhir (NET1-1, NET1-2, ...)
    created_at   TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    updated_at   TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    CONSTRAINT projects_key_unique UNIQUE (key)
);

CREATE TABLE project_user (
    id         BIGSERIAL PRIMARY KEY,
    project_id BIGINT NOT NULL REFERENCES projects (id) ON DELETE CASCADE,
    user_id    BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    CONSTRAINT project_user_project_id_user_id_unique UNIQUE (project_id, user_id)
);

CREATE TABLE tasks (
    id          BIGSERIAL PRIMARY KEY,
    project_id  BIGINT NOT NULL REFERENCES projects (id) ON DELETE CASCADE,
    number      INTEGER NOT NULL,
    title       VARCHAR(255) NOT NULL,
    description TEXT NULL,
    notes       TEXT NULL,                              -- catatan bersama task (di samping komentar)
    notes_updated_by BIGINT NULL REFERENCES users (id) ON DELETE SET NULL,  -- terakhir mengubah catatan
    notes_updated_at TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    type       VARCHAR(20) NOT NULL DEFAULT 'task',    -- task | bug | story | user_request
    priority    VARCHAR(20) NOT NULL DEFAULT 'medium',  -- lowest | low | medium | high | highest
    status      VARCHAR(20) NOT NULL DEFAULT 'todo',    -- todo | in_progress | in_review | done | take_out (dibatalkan)
    reporter_id BIGINT NULL CONSTRAINT tasks_reporter_id_foreign REFERENCES users (id) ON DELETE SET NULL,  -- NULL = user dihapus
    due_date    DATE NULL,
    position    INTEGER NOT NULL DEFAULT 0,             -- urutan kartu di kolom board
    created_at  TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    updated_at  TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    CONSTRAINT tasks_project_id_number_unique UNIQUE (project_id, number)
);
CREATE INDEX tasks_project_id_status_position_index ON tasks (project_id, status, position);

-- Assignee task: satu task bisa di-assign ke beberapa anggota project.
CREATE TABLE task_user (
    id         BIGSERIAL PRIMARY KEY,
    task_id    BIGINT NOT NULL REFERENCES tasks (id) ON DELETE CASCADE,
    user_id    BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    CONSTRAINT task_user_task_id_user_id_unique UNIQUE (task_id, user_id)
);
CREATE INDEX task_user_user_id_index ON task_user (user_id);

-- Riwayat catatan task: setiap kali disimpan, siapa yang menyimpan dan isi lengkap setelah diubah.
CREATE TABLE task_note_revisions (
    id         BIGSERIAL PRIMARY KEY,
    task_id    BIGINT NOT NULL REFERENCES tasks (id) ON DELETE CASCADE,
    user_id    BIGINT NULL REFERENCES users (id) ON DELETE SET NULL,  -- NULL = user dihapus
    body       TEXT NULL,                                             -- NULL = catatan dikosongkan
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NULL
);
CREATE INDEX task_note_revisions_task_id_id_index ON task_note_revisions (task_id, id);

CREATE TABLE comments (
    id         BIGSERIAL PRIMARY KEY,
    task_id    BIGINT NOT NULL REFERENCES tasks (id) ON DELETE CASCADE,
    user_id    BIGINT NULL CONSTRAINT comments_user_id_foreign REFERENCES users (id) ON DELETE SET NULL,  -- NULL = user dihapus
    body       TEXT NOT NULL,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE NULL
);

-- ---------------------------------------------------------------------
-- Data
-- ---------------------------------------------------------------------
-- Menandai migration sudah dijalankan, supaya "php artisan migrate" tidak membuat ulang tabel.
INSERT INTO migrations (id, migration, batch) VALUES
    (1, '0001_01_01_000000_create_users_table', 1),
    (2, '0001_01_01_000001_create_cache_table', 1),
    (3, '0001_01_01_000002_create_jobs_table', 1),
    (4, '2026_12_07_000001_create_projects_table', 1),
    (5, '2026_12_07_000002_create_tasks_table', 1),
    (6, '2026_12_08_000001_add_username_to_users_table', 1),
    (7, '2026_12_08_000002_add_role_to_users_table', 1),
    (8, '2026_12_08_000003_keep_history_when_user_deleted', 1),
    (9, '2026_12_11_000001_create_task_user_table', 1),
    (10, '2026_12_14_000001_add_notes_to_tasks_table', 1),
    (11, '2026_12_14_000002_create_task_note_revisions_table', 1),
    (12, '2026_12_15_000001_create_category_code_table', 1),
    (13, '2026_12_15_000002_sort_todo_cards_newest_first', 1);

-- Satu akun superadmin. Password awal: "password" (hash bcrypt) - ganti setelah login pertama.
-- Tidak ada pendaftaran mandiri: user lain dibuat superadmin di menu Kelola user -> Tambah user.
INSERT INTO users (id, name, username, role, email, email_verified_at, password, created_at, updated_at) VALUES
    (1, 'Ali Akbar', 'ali', 'superadmin', 'ali@pgk.local', '2026-12-07 01:12:15', '$2y$12$Bco6vnjA40KKpK9sgbSUnuFqajdjstePuDODUjpHSQJdrzC9AEmXq', '2026-12-07 01:12:15', '2026-12-07 01:12:15');

-- Contoh kode kategori; tambah/ubah di menu Kode kategori.
INSERT INTO category_code (id, code, full_code) VALUES
    (1, 'NET', 'Networking'),
    (2, 'DEV', 'Developing');

-- Karena id diisi manual, penghitung id (sequence) dimajukan agar data baru tidak bentrok.
SELECT setval(pg_get_serial_sequence('migrations',   'id'), (SELECT MAX(id) FROM migrations));
SELECT setval(pg_get_serial_sequence('users',        'id'), (SELECT MAX(id) FROM users));
SELECT setval(pg_get_serial_sequence('category_code', 'id'), (SELECT MAX(id) FROM category_code));
