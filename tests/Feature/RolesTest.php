<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use RefreshDatabase;

    /** A project owned by $owner with the given extra members, and one task (TL-1). */
    private function project(User $owner, array $members = []): Project
    {
        $project = Project::create(['name' => 'Demo', 'key' => 'TL', 'owner_id' => $owner->id]);
        $project->members()->attach(array_merge([$owner->id], array_map(fn (User $u) => $u->id, $members)));
        $project->createTask(['title' => 'Contoh', 'type' => 'task', 'priority' => 'medium', 'status' => 'todo', 'reporter_id' => $owner->id]);

        return $project;
    }

    public function test_every_role_can_create_projects(): void
    {
        $this->actingAs(User::factory()->manager()->create())->post('/projects', ['name' => 'Baru', 'category_code_id' => $this->categoryId('BR')])->assertRedirect('/projects/BR1/board');
        $this->actingAs(User::factory()->create())->post('/projects', ['name' => 'Staff', 'category_code_id' => $this->categoryId('ST')])->assertRedirect('/projects/ST1/board');
        $this->actingAs(User::factory()->supervisor()->create())->post('/projects', ['name' => 'Spv', 'category_code_id' => $this->categoryId('SP')])->assertRedirect('/projects/SP1/board');
        $this->actingAs(User::factory()->superadmin()->create())->post('/projects', ['name' => 'Lain', 'category_code_id' => $this->categoryId('LN')])->assertRedirect('/projects/LN1/board');
    }

    public function test_managers_work_in_every_project_but_only_move_their_own_tasks(): void
    {
        $owner = User::factory()->create();
        $project = $this->project($owner);   // TL-1, created by $owner
        $manager = User::factory()->manager()->create();   // not a member
        User::factory()->create(['username' => 'baru']);

        // Sees every project, including in the sidebar; the dashboard has no "assigned to me" card.
        $this->actingAs($manager)->get('/projects')->assertOk()->assertSee('Demo');
        $this->actingAs($manager)->get('/')->assertOk()->assertSee('Progres project')->assertDontSee('Ditugaskan ke saya');
        $this->actingAs($owner)->get('/')->assertOk()->assertSee('Ditugaskan ke saya');
        $this->actingAs($manager)->get('/')->assertOk()->assertSee('Semua project')->assertSee('Demo');
        $this->actingAs($manager)->get('/projects/TL/board')->assertOk()->assertSee('Tambah task');

        // Creates and edits tasks, comments, manages members.
        $this->actingAs($manager)->post('/projects/TL/tasks', ['title' => 'Dari manager', 'type' => 'task', 'priority' => 'medium', 'status' => 'todo'])
            ->assertRedirect('/projects/TL/tasks/2');
        $this->actingAs($manager)->put('/projects/TL/tasks/1', ['title' => 'Diedit manager', 'type' => 'task', 'priority' => 'high', 'status' => 'todo'])
            ->assertSessionHasNoErrors();
        $this->actingAs($manager)->post('/projects/TL/tasks/1/comments', ['body' => 'Sudah sampai mana?'])->assertRedirect();
        $this->actingAs($manager)->post('/projects/TL/members', ['member' => 'baru'])->assertRedirect();

        // Moves only tasks they created or are assigned to.
        $this->actingAs($manager)->patchJson('/projects/TL/tasks/1/move', ['status' => 'done', 'order' => [1]])->assertForbidden();
        $this->actingAs($manager)->patchJson('/projects/TL/tasks/2/move', ['status' => 'done', 'order' => [2]])->assertOk();

        // Deletes tasks and projects; renaming stays with the owner.
        $this->actingAs($manager)->delete('/projects/TL/tasks/1')->assertRedirect('/projects/TL/board');
        $this->actingAs($manager)->put('/projects/TL', ['name' => 'Ganti'])->assertForbidden();
        $this->actingAs($manager)->delete('/projects/TL')->assertRedirect('/projects');
        $this->assertModelMissing($project);
    }

    public function test_supervisors_work_in_every_project_without_being_members(): void
    {
        $owner = User::factory()->create();
        $project = $this->project($owner);
        $supervisor = User::factory()->supervisor()->create();   // not a member
        User::factory()->create(['username' => 'baru']);

        // The sidebar lists it under "Project lain", above their own projects.
        $this->actingAs($supervisor)->post('/projects', ['name' => 'Punya spv', 'category_code_id' => $this->categoryId('PS')]);
        $this->actingAs($supervisor)->get('/')->assertOk()
            ->assertSeeInOrder(['Project lain', 'Demo', 'Project saya', 'Punya spv']);
        // Staff never get that section.
        $this->actingAs($owner)->get('/')->assertOk()->assertDontSee('Project lain');

        $this->actingAs($supervisor)->get('/projects')->assertOk()->assertSee('Demo');
        $this->actingAs($supervisor)->get('/projects/TL/board')->assertOk()->assertSee('data-board', false);
        $this->actingAs($supervisor)->post('/projects/TL/tasks', ['title' => 'Dari supervisor', 'type' => 'task', 'priority' => 'medium', 'status' => 'todo'])
            ->assertRedirect('/projects/TL/tasks/2');
        $this->actingAs($supervisor)->post('/projects/TL/tasks/1/comments', ['body' => 'Cek'])->assertRedirect();
        $this->actingAs($supervisor)->post('/projects/TL/members', ['member' => 'baru'])->assertRedirect();
        $this->actingAs($supervisor)->delete('/projects/TL/tasks/1')->assertRedirect('/projects/TL/board');

        $this->assertSame(['Dari supervisor'], $project->tasks()->pluck('title')->all());
        // Renaming the project stays with its owner.
        $this->actingAs($supervisor)->put('/projects/TL', ['name' => 'Ganti'])->assertForbidden();
    }

    public function test_staff_only_see_their_projects_and_manage_the_ones_they_own(): void
    {
        $staff = User::factory()->create();
        $this->actingAs($staff)->post('/projects', ['name' => 'Milik staff', 'category_code_id' => $this->categoryId('MS')])->assertRedirect('/projects/MS1/board');
        User::factory()->create(['username' => 'teman']);

        // Owner: manages members and the project itself...
        $this->actingAs($staff)->post('/projects/MS1/members', ['member' => 'teman'])->assertRedirect();
        $this->actingAs($staff)->put('/projects/MS1', ['name' => 'Diganti'])->assertRedirect();
        $this->actingAs($staff)->post('/projects/MS1/tasks', ['title' => 'T', 'type' => 'task', 'priority' => 'medium', 'status' => 'todo'])->assertRedirect();
        // ...but deleting tasks is for supervisors.
        $this->actingAs($staff)->delete('/projects/MS1/tasks/1')->assertForbidden();

        // Someone else's project stays hidden.
        $this->project(User::factory()->create());
        $this->actingAs($staff)->get('/projects/TL/board')->assertForbidden();
        $this->actingAs($staff)->get('/projects')->assertSee('Diganti')->assertDontSee('>Demo<', false);
    }

    public function test_staff_cannot_delete_tasks_but_supervisors_can(): void
    {
        $owner = User::factory()->manager()->create();
        $staff = User::factory()->create();
        $supervisor = User::factory()->supervisor()->create();
        $project = $this->project($owner, [$staff, $supervisor]);

        // Staff still works on tasks assigned to them...
        $project->tasks()->where('number', 1)->first()->assignees()->attach($staff);
        $this->actingAs($staff)->get('/projects/TL/tasks/1')->assertOk()->assertDontSee('Hapus task');
        $this->actingAs($staff)->patchJson('/projects/TL/tasks/1/move', ['status' => 'done', 'order' => [1]])->assertOk();
        // ...but cannot delete them.
        $this->actingAs($staff)->delete('/projects/TL/tasks/1')->assertForbidden();

        $this->actingAs($supervisor)->get('/projects/TL/tasks/1')->assertSee('Hapus task');
        $this->actingAs($supervisor)->delete('/projects/TL/tasks/1')->assertRedirect('/projects/TL/board');
        $this->assertSame(0, $project->tasks()->count());
    }

    public function test_supervisors_manage_members_and_delete_but_only_the_owner_edits_the_project(): void
    {
        $owner = User::factory()->manager()->create();
        $supervisor = User::factory()->supervisor()->create();
        $staff = User::factory()->create();
        $newcomer = User::factory()->create(['username' => 'baru']);
        $project = $this->project($owner, [$supervisor, $staff]);

        $this->actingAs($staff)->get('/projects/TL/settings')->assertForbidden();
        $this->actingAs($staff)->post('/projects/TL/members', ['member' => 'baru'])->assertForbidden();

        $this->actingAs($supervisor)->get('/projects/TL/settings')->assertOk()->assertSee('Hanya pemilik project');
        $this->actingAs($supervisor)->post('/projects/TL/members', ['member' => 'baru'])->assertRedirect();
        $this->assertTrue($project->hasMember($newcomer));

        $this->actingAs($supervisor)->put('/projects/TL', ['name' => 'Ganti'])->assertForbidden();
        $this->assertSame('Demo', $project->fresh()->name);

        // Supervisors may delete any project, though.
        $this->actingAs($supervisor)->get('/projects/TL/settings')->assertSee('Hapus project');
        $this->actingAs($staff)->delete('/projects/TL')->assertForbidden();
        $this->actingAs($supervisor)->delete('/projects/TL')->assertRedirect('/projects');
        $this->assertModelMissing($project);
    }

    public function test_superadmin_sees_and_manages_every_project(): void
    {
        $owner = User::factory()->manager()->create();
        $this->project($owner);
        $admin = User::factory()->superadmin()->create();

        $this->actingAs($admin)->get('/projects')->assertOk()->assertSee('Demo');
        $this->actingAs($admin)->get('/projects/TL/board')->assertOk();
        $this->actingAs($admin)->put('/projects/TL', ['name' => 'Diganti admin'])->assertRedirect();
        $this->assertDatabaseHas('projects', ['key' => 'TL', 'name' => 'Diganti admin']);
    }

    public function test_only_superadmin_can_manage_users_and_not_their_own_role(): void
    {
        $admin = User::factory()->superadmin()->create();
        $manager = User::factory()->manager()->create();
        $staff = User::factory()->create();

        $this->actingAs($manager)->get('/users')->assertForbidden();
        $this->actingAs($manager)->patch("/users/{$staff->id}/role", ['role' => 'manager'])->assertForbidden();
        $this->assertSame(UserRole::Staff, $staff->fresh()->role);

        $this->actingAs($admin)->get('/users')->assertOk()->assertSee($staff->username);
        $this->actingAs($admin)->patch("/users/{$staff->id}/role", ['role' => 'supervisor'])->assertRedirect();
        $this->assertSame(UserRole::Supervisor, $staff->fresh()->role);

        $this->actingAs($admin)->patch("/users/{$admin->id}/role", ['role' => 'staff'])->assertSessionHas('error');
        $this->assertSame(UserRole::Superadmin, $admin->fresh()->role);

        $this->actingAs($admin)->patch("/users/{$staff->id}/role", ['role' => 'raja'])->assertSessionHasErrors('role');
    }

    private function newUserForm(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Budi Santoso', 'username' => 'Budi_Santoso', 'email' => 'budi@example.com',
            'role' => 'supervisor', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ];
    }

    public function test_superadmin_creates_a_user_who_can_then_log_in(): void
    {
        $admin = User::factory()->superadmin()->create();

        $this->actingAs($admin)->get('/users/create')->assertOk()->assertSee('Tambah user');
        $this->actingAs($admin)->post('/users', $this->newUserForm())
            ->assertRedirect('/users')->assertSessionHas('success');

        $budi = User::where('username', 'budi_santoso')->firstOrFail();
        $this->assertSame(UserRole::Supervisor, $budi->role);
        $this->assertSame('budi@example.com', $budi->email);

        // The new account works with the password the superadmin chose.
        $this->post('/logout');
        $this->post('/login', ['login' => 'budi_santoso', 'password' => 'rahasia123'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($budi);
        $this->get('/')->assertSee('@budi_santoso');
    }

    public function test_only_superadmin_can_create_users(): void
    {
        foreach ([User::factory()->manager()->create(), User::factory()->supervisor()->create(), User::factory()->create()] as $user) {
            $this->actingAs($user)->get('/users/create')->assertForbidden();
            $this->actingAs($user)->post('/users', $this->newUserForm(['role' => 'superadmin']))->assertForbidden();
        }

        $this->assertDatabaseMissing('users', ['email' => 'budi@example.com']);
    }

    public function test_new_user_form_is_validated(): void
    {
        $admin = User::factory()->superadmin()->create();
        User::factory()->create(['username' => 'budi', 'email' => 'budi@example.com']);

        $this->actingAs($admin);
        $this->post('/users', $this->newUserForm(['username' => 'BUDI', 'email' => 'lain@example.com']))->assertSessionHasErrors('username');
        $this->post('/users', $this->newUserForm(['username' => 'budi santoso']))->assertSessionHasErrors('username');
        $this->post('/users', $this->newUserForm(['username' => 'bu']))->assertSessionHasErrors('username');
        $this->post('/users', $this->newUserForm(['username' => 'budi_baru']))->assertSessionHasErrors('email');
        $this->post('/users', $this->newUserForm(['username' => 'budi_baru', 'email' => 'x@example.com', 'role' => 'raja']))->assertSessionHasErrors('role');
        $this->post('/users', $this->newUserForm(['username' => 'budi_baru', 'email' => 'x@example.com', 'password_confirmation' => 'beda']))->assertSessionHasErrors('password');

        $this->assertSame(2, User::count());
    }

    public function test_user_create_command_makes_the_first_superadmin(): void
    {
        $this->artisan('user:create', [
            '--name' => 'Ali Akbar', '--username' => 'Ali', '--email' => 'ali@pgk.local', '--password' => 'rahasia123',
        ])->assertSuccessful();

        $ali = User::where('username', 'ali')->firstOrFail();
        $this->assertSame(UserRole::Superadmin, $ali->role);
        $this->post('/login', ['login' => 'ali', 'password' => 'rahasia123'])->assertRedirect(route('dashboard'));

        // Duplicate username, bad role and short password are refused.
        $this->artisan('user:create', ['--name' => 'X', '--username' => 'ali', '--email' => 'x@example.com', '--password' => 'rahasia123'])->assertFailed();
        $this->artisan('user:create', ['--name' => 'X', '--username' => 'xx_x', '--email' => 'x@example.com', '--role' => 'raja', '--password' => 'rahasia123'])->assertFailed();
        $this->artisan('user:create', ['--name' => 'X', '--username' => 'xx_x', '--email' => 'x@example.com', '--password' => 'pendek'])->assertFailed();
        $this->assertSame(1, User::count());
    }

    public function test_user_role_command_changes_a_role(): void
    {
        $user = User::factory()->create(['username' => 'ali']);

        $this->artisan('user:role', ['login' => 'ali', 'role' => 'superadmin'])->assertSuccessful();
        $this->assertSame(UserRole::Superadmin, $user->fresh()->role);

        $this->artisan('user:role', ['login' => 'tidak_ada', 'role' => 'staff'])->assertFailed();
        $this->artisan('user:role', ['login' => 'ali', 'role' => 'raja'])->assertFailed();
    }

    public function test_superadmin_edits_a_user_and_can_keep_or_change_the_password(): void
    {
        $admin = User::factory()->superadmin()->create();
        $budi = User::factory()->create(['username' => 'budi', 'email' => 'budi@example.com', 'password' => 'lama-12345']);

        $this->actingAs($admin)->get("/users/{$budi->id}/edit")->assertOk()->assertSee('budi@example.com');

        // Their own username/email is allowed; a blank password keeps the old one.
        $this->actingAs($admin)->put("/users/{$budi->id}", [
            'name' => 'Budi S', 'username' => 'Budi', 'email' => 'budi@example.com', 'role' => 'supervisor', 'password' => '',
        ])->assertRedirect('/users');

        $budi->refresh();
        $this->assertSame(['Budi S', 'budi', UserRole::Supervisor], [$budi->name, $budi->username, $budi->role]);
        $this->assertTrue(Hash::check('lama-12345', $budi->password));

        $this->actingAs($admin)->put("/users/{$budi->id}", [
            'name' => 'Budi S', 'username' => 'budi', 'email' => 'budi@example.com', 'role' => 'supervisor',
            'password' => 'baru-12345', 'password_confirmation' => 'baru-12345',
        ])->assertRedirect('/users');
        $this->assertTrue(Hash::check('baru-12345', $budi->fresh()->password));

        // Taking someone else's username is refused.
        $this->actingAs($admin)->from("/users/{$budi->id}/edit")->put("/users/{$budi->id}", [
            'name' => 'Budi S', 'username' => $admin->username, 'email' => 'budi@example.com', 'role' => 'staff',
        ])->assertSessionHasErrors('username');
    }

    public function test_superadmin_cannot_change_their_own_role_through_the_edit_form(): void
    {
        $admin = User::factory()->superadmin()->create();

        $this->actingAs($admin)->put("/users/{$admin->id}", [
            'name' => 'Admin Baru', 'username' => $admin->username, 'email' => $admin->email, 'role' => 'staff',
        ])->assertRedirect('/users');

        $this->assertSame(['Admin Baru', UserRole::Superadmin], [$admin->fresh()->name, $admin->fresh()->role]);
    }

    public function test_deleting_a_user_keeps_their_tasks_and_comments(): void
    {
        $admin = User::factory()->superadmin()->create();
        $owner = User::factory()->manager()->create();
        $rina = User::factory()->create(['name' => 'Rina']);
        $project = $this->project($owner, [$rina]);

        $task = $project->createTask(['title' => 'Dari Rina', 'type' => 'bug', 'priority' => 'high', 'status' => 'todo',
            'reporter_id' => $rina->id, 'assignee_ids' => [$rina->id]]);
        $task->comments()->create(['user_id' => $rina->id, 'body' => 'Komentar Rina']);

        $this->actingAs($admin)->delete("/users/{$rina->id}")->assertRedirect('/users');

        $this->assertModelMissing($rina);
        $task->refresh();
        $this->assertNull($task->reporter_id);
        $this->assertTrue($task->assignees->isEmpty());
        $this->assertDatabaseHas('comments', ['body' => 'Komentar Rina', 'user_id' => null]);
        $this->assertFalse($project->hasMember($rina));

        $this->actingAs($owner)->get("/projects/TL/tasks/{$task->number}")
            ->assertOk()->assertSee('User dihapus')->assertSee('Komentar Rina');
    }

    public function test_users_who_own_projects_or_yourself_cannot_be_deleted(): void
    {
        $admin = User::factory()->superadmin()->create();
        $owner = User::factory()->manager()->create();
        $this->project($owner);

        $this->actingAs($admin)->delete("/users/{$owner->id}")->assertSessionHas('error');
        $this->actingAs($admin)->delete("/users/{$admin->id}")->assertSessionHas('error');

        $this->assertModelExists($owner);
        $this->assertModelExists($admin);
    }

    public function test_only_superadmin_can_edit_or_delete_users(): void
    {
        $target = User::factory()->create();

        foreach ([User::factory()->manager()->create(), User::factory()->supervisor()->create(), User::factory()->create()] as $user) {
            $this->actingAs($user)->get("/users/{$target->id}/edit")->assertForbidden();
            $this->actingAs($user)->put("/users/{$target->id}", ['name' => 'X', 'username' => 'xx', 'email' => 'x@example.com', 'role' => 'superadmin'])->assertForbidden();
            $this->actingAs($user)->delete("/users/{$target->id}")->assertForbidden();
        }

        $this->assertModelExists($target);
        $this->assertSame(UserRole::Staff, $target->fresh()->role);
    }

    public function test_only_the_assignee_creator_or_a_supervisor_can_move_a_task(): void
    {
        $creator = User::factory()->create();
        $assignee = User::factory()->create();
        $other = User::factory()->create();
        $supervisor = User::factory()->supervisor()->create();
        $project = $this->project($creator, [$assignee, $other]);   // TL-1, created by $creator
        $project->tasks()->where('number', 1)->first()->assignees()->attach($assignee);
        $move = fn (User $user, string $status) => $this->actingAs($user)
            ->patchJson('/projects/TL/tasks/1/move', ['status' => $status, 'order' => [1]]);

        // On the board, only their card can be picked up.
        $this->actingAs($other)->get('/projects/TL/board')->assertOk()->assertDontSee('data-movable', false);
        $this->actingAs($assignee)->get('/projects/TL/board')->assertSee('data-movable', false);

        $move($other, 'done')->assertForbidden();
        $move($assignee, 'in_progress')->assertOk();
        $move($creator, 'in_review')->assertOk();
        $move($supervisor, 'todo')->assertOk();   // supervisors move every task
        $move(User::factory()->superadmin()->create(), 'done')->assertOk();

        // The Status field in the edit form follows the same rule; other fields stay editable.
        $form = ['title' => 'Judul baru', 'type' => 'task', 'priority' => 'medium', 'assignee_ids' => [$assignee->id]];
        $this->actingAs($other)->get('/projects/TL/tasks/1/edit')->assertSee('Hanya assignee, pembuat task, atau supervisor');
        $this->actingAs($other)->put('/projects/TL/tasks/1', $form + ['status' => 'todo'])->assertSessionHasErrors('status');
        $this->actingAs($other)->put('/projects/TL/tasks/1', $form + ['status' => 'done'])->assertSessionHasNoErrors();
        $this->assertSame('Judul baru', $project->tasks()->first()->title);
        $this->assertSame('done', $project->tasks()->first()->status->value);
    }
}
