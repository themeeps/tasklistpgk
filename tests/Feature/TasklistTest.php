<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TasklistTest extends TestCase
{
    use RefreshDatabase;

    private function projectFor(User $owner, string $key = 'TL'): Project
    {
        $project = Project::create(['name' => 'Demo', 'key' => $key, 'owner_id' => $owner->id]);
        $project->members()->attach($owner->id);

        return $project;
    }

    private function taskData(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Bikin halaman login',
            'type' => 'task',
            'priority' => 'medium',
            'status' => 'todo',
        ];
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Masuk');
    }

    public function test_user_can_register_and_reach_dashboard(): void
    {
        $this->post('/register', [
            'name' => 'Budi',
            'username' => 'Budi_Santoso',
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'budi@example.com', 'username' => 'budi_santoso']);
        $this->get('/')->assertOk()->assertSee('Halo, Budi')->assertSee('@budi_santoso');
    }

    public function test_register_rejects_taken_or_invalid_usernames(): void
    {
        User::factory()->create(['username' => 'budi']);
        $form = ['name' => 'Budi', 'email' => 'budi2@example.com', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'];

        $this->post('/register', $form + ['username' => 'BUDI'])->assertSessionHasErrors('username');
        $this->post('/register', $form + ['username' => 'budi santoso'])->assertSessionHasErrors('username');
        $this->post('/register', $form + ['username' => 'bu'])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_user_can_log_in_with_email_or_username(): void
    {
        $user = User::factory()->create(['username' => 'rina', 'email' => 'rina@example.com']);

        $this->post('/login', ['login' => 'rina@example.com', 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        // Username is case-insensitive.
        $this->post('/login', ['login' => 'Rina', 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_rejects_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['login' => $user->email, 'password' => 'salah'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => $user->username, 'password' => 'salah'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => 'tidak_ada', 'password' => 'password'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_creating_a_project_makes_creator_owner_and_member(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/projects', ['name' => 'Website', 'key' => 'web'])
            ->assertRedirect('/projects/WEB/board');

        $project = Project::where('key', 'WEB')->firstOrFail();
        $this->assertTrue($project->isOwner($user));
        $this->assertTrue($project->hasMember($user));
    }

    public function test_tasks_get_sequential_numbers_that_are_never_reused(): void
    {
        $user = User::factory()->create();
        $this->projectFor($user);

        $this->actingAs($user)->post("/projects/TL/tasks", $this->taskData())->assertRedirect('/projects/TL/tasks/1');
        $this->actingAs($user)->post("/projects/TL/tasks", $this->taskData())->assertRedirect('/projects/TL/tasks/2');

        $this->actingAs($user)->delete('/projects/TL/tasks/2')->assertRedirect('/projects/TL/board');
        $this->actingAs($user)->post("/projects/TL/tasks", $this->taskData())->assertRedirect('/projects/TL/tasks/3');

        $this->get('/projects/TL/tasks/1')->assertOk()->assertSee('TL-1')->assertSee('Bikin halaman login');
        $this->get('/projects/TL/board')->assertOk()->assertSee('TL-3');
        $this->get('/projects/TL/tasks?q=TL-3')->assertOk()->assertSee('TL-3')->assertDontSee('TL-1<');
    }

    public function test_search_ignores_letter_case(): void
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);
        $project->createTask($this->taskData(['title' => 'Perbaiki Keranjang Belanja', 'reporter_id' => $user->id]));
        $project->createTask($this->taskData(['title' => 'Halaman FAQ', 'reporter_id' => $user->id]));

        $this->actingAs($user)->get('/projects/TL/tasks?q=keranjang')
            ->assertOk()->assertSee('Perbaiki Keranjang Belanja')->assertDontSee('Halaman FAQ');
    }

    public function test_non_members_cannot_see_or_change_a_project(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $project = $this->projectFor($owner);
        $task = $project->createTask($this->taskData(['reporter_id' => $owner->id]));

        $this->actingAs($stranger)->get('/projects/TL/board')->assertForbidden();
        $this->actingAs($stranger)->get('/projects/TL/tasks/1')->assertForbidden();
        $this->actingAs($stranger)->patchJson('/projects/TL/tasks/1/move', ['status' => 'done', 'order' => [1]])->assertForbidden();

        $this->assertSame(TaskStatus::Todo, $task->fresh()->status);
    }

    public function test_task_urls_are_scoped_to_their_project(): void
    {
        $user = User::factory()->create();
        $a = $this->projectFor($user, 'AAA');
        $this->projectFor($user, 'BBB');
        $a->createTask($this->taskData(['reporter_id' => $user->id]));

        $this->actingAs($user)->get('/projects/AAA/tasks/1')->assertOk();
        $this->actingAs($user)->get('/projects/BBB/tasks/1')->assertNotFound();
    }

    public function test_assignee_must_be_a_project_member(): void
    {
        $user = User::factory()->create();
        $outsider = User::factory()->create();
        $this->projectFor($user);

        $this->actingAs($user)
            ->post('/projects/TL/tasks', $this->taskData(['assignee_id' => $outsider->id]))
            ->assertSessionHasErrors('assignee_id');
    }

    public function test_board_move_changes_status_and_order(): void
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);
        foreach (['A', 'B', 'C'] as $title) {
            $project->createTask($this->taskData(['title' => $title, 'reporter_id' => $user->id]));
        }
        $project->createTask($this->taskData(['title' => 'D', 'status' => 'done', 'reporter_id' => $user->id]));

        // Drag task 2 into "done", above task 4.
        $this->actingAs($user)
            ->patchJson('/projects/TL/tasks/2/move', ['status' => 'done', 'order' => [2, 4]])
            ->assertOk()
            ->assertJson(['status' => 'done']);

        $done = $project->tasks()->where('status', 'done')->orderBy('position')->pluck('number')->all();
        $this->assertSame([2, 4], $done);

        // Reorder inside "todo": 3 before 1.
        $this->actingAs($user)->patchJson('/projects/TL/tasks/3/move', ['status' => 'todo', 'order' => [3, 1]])->assertOk();
        $todo = $project->tasks()->where('status', 'todo')->orderBy('position')->pluck('number')->all();
        $this->assertSame([3, 1], $todo);
    }

    public function test_members_can_comment_and_only_author_or_owner_can_delete(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $other = User::factory()->create();
        $project = $this->projectFor($owner);
        $project->members()->attach([$member->id, $other->id]);
        $project->createTask($this->taskData(['reporter_id' => $owner->id]));

        $this->actingAs($member)->post('/projects/TL/tasks/1/comments', ['body' => 'Saya ambil ya'])->assertRedirect();
        $comment = Task::first()->comments()->firstOrFail();

        $this->actingAs($other)->delete("/projects/TL/tasks/1/comments/{$comment->id}")->assertForbidden();
        $this->actingAs($owner)->delete("/projects/TL/tasks/1/comments/{$comment->id}")->assertRedirect();
        $this->assertModelMissing($comment);
    }

    public function test_only_owner_manages_members_and_removed_members_lose_assignments(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create(['email' => 'rina@example.com']);
        $project = $this->projectFor($owner);

        $this->actingAs($owner)->post('/projects/TL/members', ['member' => 'rina@example.com'])->assertRedirect();
        $this->assertTrue($project->hasMember($member));

        // Members can also be added by username.
        $budi = User::factory()->create(['username' => 'budi']);
        $this->actingAs($owner)->post('/projects/TL/members', ['member' => 'Budi'])->assertRedirect();
        $this->assertTrue($project->hasMember($budi));

        $this->actingAs($owner)->post('/projects/TL/members', ['member' => 'tidak_ada'])->assertSessionHasErrors('member');

        $this->actingAs($member)->get('/projects/TL/settings')->assertForbidden();

        $task = $project->createTask($this->taskData(['reporter_id' => $owner->id, 'assignee_id' => $member->id]));
        $this->actingAs($owner)->delete("/projects/TL/members/{$member->id}")->assertRedirect();

        $this->assertFalse($project->hasMember($member));
        $this->assertNull($task->fresh()->assignee_id);
    }

    public function test_dashboard_lists_my_open_tasks(): void
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);
        $project->createTask($this->taskData(['title' => 'Tugas terbuka', 'assignee_id' => $user->id, 'reporter_id' => $user->id]));
        $project->createTask($this->taskData(['title' => 'Tugas selesai', 'status' => 'done', 'assignee_id' => $user->id, 'reporter_id' => $user->id]));

        $this->actingAs($user)->get('/')->assertOk()->assertSee('Tugas terbuka')->assertDontSee('Tugas selesai');
    }
}
