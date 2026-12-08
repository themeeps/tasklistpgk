-- =====================================================================
-- Tasklist (Laravel 12) - struktur tabel + data contoh untuk PostgreSQL
--
-- Cara pakai di DBeaver:
--   1. Buat database kosong bernama "tasklist" (klik kanan Databases > Create New Database).
--   2. Buka SQL Editor yang tersambung ke database "tasklist".
--   3. Jalankan seluruh skrip ini dengan Execute SQL Script (Alt+X).
--
-- PERINGATAN: skrip ini menghapus lalu membuat ulang semua tabel aplikasi.
-- Login demo: demo@example.com atau username "demo" / password   (juga rina / password)
-- =====================================================================

DROP TABLE IF EXISTS comments, tasks, project_user, projects, sessions, password_reset_tokens,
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
    email             VARCHAR(255) NOT NULL,
    email_verified_at TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    password          VARCHAR(255) NOT NULL,
    remember_token    VARCHAR(100) NULL,
    created_at        TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    updated_at        TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    CONSTRAINT users_email_unique UNIQUE (email),
    CONSTRAINT users_username_unique UNIQUE (username)
);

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
CREATE TABLE projects (
    id           BIGSERIAL PRIMARY KEY,
    name         VARCHAR(255) NOT NULL,
    key          VARCHAR(10) NOT NULL,
    description  TEXT NULL,
    owner_id     BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    task_counter INTEGER NOT NULL DEFAULT 0,  -- nomor task terakhir (WTO-1, WTO-2, ...)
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
    type        VARCHAR(20) NOT NULL DEFAULT 'task',    -- task | bug | story
    priority    VARCHAR(20) NOT NULL DEFAULT 'medium',  -- lowest | low | medium | high | highest
    status      VARCHAR(20) NOT NULL DEFAULT 'todo',    -- todo | in_progress | in_review | done
    assignee_id BIGINT NULL REFERENCES users (id) ON DELETE SET NULL,
    reporter_id BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    due_date    DATE NULL,
    position    INTEGER NOT NULL DEFAULT 0,             -- urutan kartu di kolom board
    created_at  TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    updated_at  TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    CONSTRAINT tasks_project_id_number_unique UNIQUE (project_id, number)
);
CREATE INDEX tasks_project_id_status_position_index ON tasks (project_id, status, position);

CREATE TABLE comments (
    id         BIGSERIAL PRIMARY KEY,
    task_id    BIGINT NOT NULL REFERENCES tasks (id) ON DELETE CASCADE,
    user_id    BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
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
    (6, '2026_12_08_000001_add_username_to_users_table', 1);

-- Password kedua akun: "password" (hash bcrypt)
INSERT INTO users (id, name, username, email, email_verified_at, password, created_at, updated_at) VALUES
    (1, 'Demo User',   'demo', 'demo@example.com', '2026-12-07 01:12:15', '$2y$12$aDqw0up5bJLCr0mDhU5rq.bjvNvfkGcg1WYmDsiQen95IM6EOfU1.', '2026-12-07 01:12:15', '2026-12-07 01:12:15'),
    (2, 'Rina Wijaya', 'rina', 'rina@example.com', '2026-12-07 01:12:15', '$2y$12$dRFNv43Wyy1ELyaQCVp0xOIoQqnAqRmRPrVIqvP3wR7cTYVDYv/qm', '2026-12-07 01:12:16', '2026-12-07 01:12:16');

INSERT INTO projects (id, name, key, description, owner_id, task_counter, created_at, updated_at) VALUES
    (1, 'Website Toko Online', 'WTO', 'Pembuatan website toko online beserta panel admin.', 1, 10, '2026-12-07 01:12:16', '2026-12-07 01:12:16');

INSERT INTO project_user (id, project_id, user_id, created_at, updated_at) VALUES
    (1, 1, 1, '2026-12-07 01:12:16', '2026-12-07 01:12:16'),
    (2, 1, 2, '2026-12-07 01:12:16', '2026-12-07 01:12:16');

INSERT INTO tasks (id, project_id, number, title, description, type, priority, status, assignee_id, reporter_id, due_date, position, created_at, updated_at) VALUES
    (1,  1, 1,  'Desain halaman beranda',                      'Detail untuk: Desain halaman beranda.',                      'story', 'high',    'done',        2,    1, '2026-11-27', 1, '2026-12-07 01:12:16', '2026-12-07 01:12:16'),
    (2,  1, 2,  'Setup project Laravel & database',            'Detail untuk: Setup project Laravel & database.',            'task',  'highest', 'done',        1,    1, '2026-11-25', 2, '2026-12-07 01:12:16', '2026-12-07 01:12:16'),
    (3,  1, 3,  'Halaman daftar produk dengan filter kategori', 'Detail untuk: Halaman daftar produk dengan filter kategori.', 'story', 'high',    'in_review',   1,    1, '2026-12-09', 1, '2026-12-07 01:12:16', '2026-12-07 01:12:16'),
    (4,  1, 4,  'Keranjang belanja',                           'Detail untuk: Keranjang belanja.',                           'story', 'highest', 'in_progress', 1,    1, '2026-12-12', 1, '2026-12-07 01:12:16', '2026-12-07 01:12:16'),
    (5,  1, 5,  'Tombol checkout tidak merespons di Safari',   'Detail untuk: Tombol checkout tidak merespons di Safari.',   'bug',   'high',    'in_progress', 2,    1, '2026-12-06', 2, '2026-12-07 01:12:16', '2026-12-07 01:12:16'),
    (6,  1, 6,  'Integrasi payment gateway',                   'Detail untuk: Integrasi payment gateway.',                   'story', 'high',    'todo',        NULL, 1, '2026-12-21', 1, '2026-12-07 01:12:16', '2026-12-07 01:12:16'),
    (7,  1, 7,  'Email konfirmasi pesanan',                    'Detail untuk: Email konfirmasi pesanan.',                    'task',  'medium',  'todo',        2,    1, '2026-12-17', 2, '2026-12-07 01:12:16', '2026-12-07 01:12:16'),
    (8,  1, 8,  'Gambar produk pecah di layar kecil',          'Detail untuk: Gambar produk pecah di layar kecil.',          'bug',   'medium',  'todo',        NULL, 1, NULL,         3, '2026-12-07 01:12:16', '2026-12-07 01:12:16'),
    (9,  1, 9,  'Halaman FAQ',                                 'Detail untuk: Halaman FAQ.',                                 'task',  'low',     'todo',        NULL, 1, NULL,         4, '2026-12-07 01:12:16', '2026-12-07 01:12:16'),
    (10, 1, 10, 'Optimasi ukuran gambar',                      'Detail untuk: Optimasi ukuran gambar.',                      'task',  'lowest',  'todo',        1,    1, NULL,         5, '2026-12-07 01:12:16', '2026-12-07 01:12:16');

INSERT INTO comments (id, task_id, user_id, body, created_at, updated_at) VALUES
    (1, 4, 2, 'Jumlah barang di keranjang perlu disimpan di session juga untuk tamu, ya.', '2026-12-07 01:12:16', '2026-12-07 01:12:16'),
    (2, 4, 1, 'Siap, sedang saya kerjakan.', '2026-12-07 01:12:16', '2026-12-07 01:12:16');

-- Karena id diisi manual, penghitung id (sequence) dimajukan agar data baru tidak bentrok.
SELECT setval(pg_get_serial_sequence('migrations',   'id'), (SELECT MAX(id) FROM migrations));
SELECT setval(pg_get_serial_sequence('users',        'id'), (SELECT MAX(id) FROM users));
SELECT setval(pg_get_serial_sequence('projects',     'id'), (SELECT MAX(id) FROM projects));
SELECT setval(pg_get_serial_sequence('project_user', 'id'), (SELECT MAX(id) FROM project_user));
SELECT setval(pg_get_serial_sequence('tasks',        'id'), (SELECT MAX(id) FROM tasks));
SELECT setval(pg_get_serial_sequence('comments',     'id'), (SELECT MAX(id) FROM comments));
