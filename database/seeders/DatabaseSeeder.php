<?php

namespace Database\Seeders;

use App\Models\CategoryCode;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo data: one account per role and one project with tasks.
     * Every account uses the password "password". Log in with email or username.
     */
    public function run(): void
    {
        User::factory()->superadmin()->create([
            'name' => 'Administrator',
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        // Supervisor who owns the demo project.
        $demo = User::factory()->supervisor()->create([
            'name' => 'Demo User',
            'username' => 'demo',
            'email' => 'demo@example.com',
            'password' => 'password',
        ]);

        // Manager: not a member, but works in every project like a supervisor.
        User::factory()->manager()->create([
            'name' => 'Budi Santoso',
            'username' => 'budi',
            'email' => 'budi@example.com',
            'password' => 'password',
        ]);

        $rina = User::factory()->create([
            'name' => 'Rina Wijaya',
            'username' => 'rina',
            'email' => 'rina@example.com',
            'password' => 'password',
        ]);

        CategoryCode::insert([
            ['code' => 'NET', 'full_code' => 'Networking'],
            ['code' => 'DEV', 'full_code' => 'Developing'],
        ]);

        $project = Project::create([
            'name' => 'Website Toko Online',
            'key' => 'DEV1',
            'category_code_id' => CategoryCode::where('code', 'DEV')->value('id'),
            'description' => 'Pembuatan website toko online beserta panel admin.',
            'owner_id' => $demo->id,
        ]);
        $project->members()->attach([$demo->id, $rina->id]);

        $tasks = [
            ['Desain halaman beranda', 'story', 'high', 'done', [$rina], -10],
            ['Setup project Laravel & database', 'task', 'highest', 'done', [$demo], -12],
            ['Halaman daftar produk dengan filter kategori', 'story', 'high', 'in_review', [$demo], 2],
            ['Keranjang belanja', 'story', 'highest', 'in_progress', [$demo, $rina], 5],
            ['Tombol checkout tidak merespons di Safari', 'bug', 'high', 'in_progress', [$rina], -1],
            ['Integrasi payment gateway', 'story', 'high', 'todo', [], 14],
            ['Email konfirmasi pesanan', 'task', 'medium', 'todo', [$rina], 10],
            ['Gambar produk pecah di layar kecil', 'bug', 'medium', 'todo', [], null],
            ['Halaman FAQ', 'task', 'low', 'todo', [], null],
            ['Optimasi ukuran gambar', 'task', 'lowest', 'todo', [$demo], null],
        ];

        foreach ($tasks as [$title, $type, $priority, $status, $assignees, $dueInDays]) {
            $project->createTask([
                'title' => $title,
                'description' => "Detail untuk: {$title}.",
                'type' => $type,
                'priority' => $priority,
                'status' => $status,
                'assignee_ids' => array_map(fn ($user) => $user->id, $assignees),
                'reporter_id' => $demo->id,
                'due_date' => $dueInDays === null ? null : today()->addDays($dueInDays),
            ]);
        }

        $cart = $project->tasks()->where('title', 'Keranjang belanja')->first();
        $cart->comments()->create(['user_id' => $rina->id, 'body' => 'Jumlah barang di keranjang perlu disimpan di session juga untuk tamu, ya.']);
        $cart->comments()->create(['user_id' => $demo->id, 'body' => 'Siap, sedang saya kerjakan.']);
    }
}
