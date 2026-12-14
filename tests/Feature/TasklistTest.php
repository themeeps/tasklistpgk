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

    public function test_there_is_no_public_sign_up(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Budi', 'username' => 'budi', 'email' => 'budi@example.com',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'budi@example.com']);
        $this->get('/login')->assertOk()->assertDontSee('Daftar');
    }

    public function test_every_user_can_change_their_own_password(): void
    {
        $user = User::factory()->create(['username' => 'rina']);   // staff, password "password"
        $change = fn (array $data) => $this->actingAs($user)->from('/password')->put('/password', $data);

        $this->get('/password')->assertRedirect('/login');   // guests
        $this->actingAs($user)->get('/password')->assertOk()->assertSee('Ubah password');
        $this->actingAs($user)->get('/')->assertSee(route('password.edit'), false);   // link in the user menu

        // Wrong current password, mismatched confirmation, too short, same as before.
        $change(['current_password' => 'salah', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertSessionHasErrors('current_password');
        $change(['current_password' => 'password', 'password' => 'rahasia123', 'password_confirmation' => 'beda1234'])
            ->assertSessionHasErrors('password');
        $change(['current_password' => 'password', 'password' => 'pendek', 'password_confirmation' => 'pendek'])
            ->assertSessionHasErrors('password');
        $change(['current_password' => 'password', 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertSessionHasErrors('password');

        $change(['current_password' => 'password', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertSessionHasNoErrors()->assertRedirect('/password');

        // Only the new password works from now on.
        $this->post('/logout');
        $this->post('/login', ['login' => 'rina', 'password' => 'password'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => 'rina', 'password' => 'rahasia123'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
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
        $user = User::factory()->create();   // staff

        $this->actingAs($user)
            ->post('/projects', ['name' => 'Website', 'key' => 'web'])
            ->assertRedirect('/projects/WEB/board');

        $project = Project::where('key', 'WEB')->firstOrFail();
        $this->assertTrue($project->isOwner($user));
        $this->assertTrue($project->hasMember($user));
    }

    public function test_tasks_get_sequential_numbers_that_are_never_reused(): void
    {
        $user = User::factory()->supervisor()->create();   // supervisors may delete tasks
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
            ->post('/projects/TL/tasks', $this->taskData(['assignee_ids' => [$outsider->id]]))
            ->assertSessionHasErrors('assignee_ids.0');
        $this->assertSame(0, Task::count());
    }

    public function test_a_task_can_have_several_assignees(): void
    {
        $owner = User::factory()->create(['name' => 'Ani']);
        $budi = User::factory()->create(['name' => 'Budi']);
        $cici = User::factory()->create(['name' => 'Cici']);
        $other = User::factory()->create(['name' => 'Dodi']);
        $project = $this->projectFor($owner);
        $project->members()->attach([$budi->id, $cici->id, $other->id]);

        $this->actingAs($owner)
            ->post('/projects/TL/tasks', $this->taskData(['assignee_ids' => [$budi->id, $cici->id]]))
            ->assertRedirect('/projects/TL/tasks/1');
        $task = Task::firstOrFail();
        $this->assertSame(['Budi', 'Cici'], $task->assignees->pluck('name')->all());

        // Every assignee sees it on their dashboard and may move it; other members may not.
        $this->actingAs($budi)->get('/')->assertSee('Bikin halaman login');
        $this->actingAs($cici)->get('/')->assertSee('Bikin halaman login');
        $this->actingAs($other)->get('/')->assertDontSee('Bikin halaman login');
        $this->actingAs($cici)->patchJson('/projects/TL/tasks/1/move', ['status' => 'in_progress', 'order' => [1]])->assertOk();
        $this->actingAs($other)->patchJson('/projects/TL/tasks/1/move', ['status' => 'done', 'order' => [1]])->assertForbidden();

        // The backlog filter finds the task by any of its assignees.
        $numbers = fn (string $assignee) => $this->actingAs($owner)->get("/projects/TL/tasks?assignee={$assignee}")
            ->viewData('tasks')->pluck('number')->all();
        $this->assertSame([1], $numbers((string) $cici->id));
        $this->assertSame([], $numbers((string) $other->id));
        $this->assertSame([], $numbers('none'));

        // Editing replaces the list; ticking nobody leaves the task unassigned.
        $form = $this->taskData(['status' => 'in_progress']);
        $this->actingAs($owner)->put('/projects/TL/tasks/1', $form + ['assignee_ids' => [$other->id]])->assertSessionHasNoErrors();
        $this->assertSame(['Dodi'], $task->fresh()->assignees->pluck('name')->all());
        $this->actingAs($owner)->put('/projects/TL/tasks/1', $form)->assertSessionHasNoErrors();
        $this->assertTrue($task->fresh()->assignees->isEmpty());
        $this->assertSame([1], $numbers('none'));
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

    public function test_members_keep_a_shared_note_on_each_task(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create(['name' => 'Rina']);
        $outsider = User::factory()->create();
        $project = $this->projectFor($owner);
        $project->members()->attach($member->id);
        $project->createTask($this->taskData(['reporter_id' => $owner->id]));

        $this->actingAs($owner)->get('/projects/TL/tasks/1')->assertOk()->assertSee('Catatan')->assertSee('Simpan catatan');

        $this->actingAs($member)->put('/projects/TL/tasks/1/notes', ['notes' => 'Server staging: 10.0.0.5'])
            ->assertRedirect('/projects/TL/tasks/1#notes');
        $task = Task::firstOrFail();
        $this->assertSame('Server staging: 10.0.0.5', $task->notes);
        $this->assertSame($member->id, $task->notes_updated_by);

        $this->actingAs($owner)->get('/projects/TL/tasks/1')->assertSee('Server staging: 10.0.0.5')->assertSee('Diubah Rina');

        // Non-members cannot read or change it; emptying the field clears the note.
        $this->actingAs($outsider)->put('/projects/TL/tasks/1/notes', ['notes' => 'Bukan urusanku'])->assertForbidden();
        $this->actingAs($owner)->put('/projects/TL/tasks/1/notes', ['notes' => ''])->assertSessionHasNoErrors();
        $this->assertNull($task->fresh()->notes);
    }

    public function test_backlog_filters_open_in_a_popup_and_show_active_chips(): void
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);
        $project->createTask($this->taskData(['title' => 'Bug login', 'type' => 'bug', 'reporter_id' => $user->id]));
        $project->createTask($this->taskData(['title' => 'Halaman FAQ', 'reporter_id' => $user->id]));

        $this->actingAs($user)->get('/projects/TL/tasks')->assertOk()
            ->assertSee('id="taskFilters"', false)->assertSee('Filter task')->assertDontSee('Reset semua');

        $this->get('/projects/TL/tasks?type=bug&assignee=none')->assertOk()
            ->assertSee('Tipe: Bug')->assertSee('Belum di-assign')->assertSee('Reset semua')
            ->assertSee('Bug login')->assertDontSee('Halaman FAQ')
            // Removing the "Tipe" chip keeps the other filter.
            ->assertSee('href="'.url('/projects/TL/tasks?assignee=none').'"', false);

        // The board shares the popup, without the status filter.
        $this->get('/projects/TL/board')->assertOk()->assertSee('id="taskFilters"', false)->assertDontSee('tf-status-all');
    }

    public function test_note_history_shows_who_changed_which_lines(): void
    {
        $owner = User::factory()->create(['name' => 'Ani Pemilik']);
        $rina = User::factory()->create(['name' => 'Rina Wijaya']);
        $project = $this->projectFor($owner);
        $project->members()->attach($rina->id);
        $project->createTask($this->taskData(['reporter_id' => $owner->id]));
        $save = fn (User $user, string $notes) => $this->actingAs($user)->put('/projects/TL/tasks/1/notes', ['notes' => $notes]);

        $save($owner, "Server: 10.0.0.4\r\nPort: 22");
        $save($rina, "Server: 10.0.0.5\r\nPort: 22");
        $save($rina, "Server: 10.0.0.5\r\nPort: 22");   // unchanged: no new history entry

        $task = Task::firstOrFail();
        $this->assertSame("Server: 10.0.0.5\nPort: 22", $task->notes);
        $this->assertSame(2, $task->noteRevisions()->count());

        $this->actingAs($owner)->get('/projects/TL/tasks/1')->assertOk()
            ->assertSee('Riwayat perubahan')
            ->assertViewHas('noteHistory', function ($history) use ($rina, $owner) {
                [$latest, $first] = $history->all();

                return $latest['revision']->user_id === $rina->id
                    && $latest['changes'] === [
                        ['type' => '-', 'line' => 'Server: 10.0.0.4'],
                        ['type' => '+', 'line' => 'Server: 10.0.0.5'],
                    ]
                    && $first['revision']->user_id === $owner->id
                    && count($first['changes']) === 2;   // both lines added
            })
            ->assertSeeInOrder(['Rina Wijaya', 'Server: 10.0.0.4', 'Server: 10.0.0.5', 'Ani Pemilik']);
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

        $task = $project->createTask($this->taskData(['reporter_id' => $owner->id, 'assignee_ids' => [$member->id, $budi->id]]));
        $this->actingAs($owner)->delete("/projects/TL/members/{$member->id}")->assertRedirect();

        // Only the removed member is taken off the task; the other assignee stays.
        $this->assertFalse($project->hasMember($member));
        $this->assertSame([$budi->id], $task->fresh()->assignees->modelKeys());
    }

    public function test_dashboard_lists_my_open_tasks(): void
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);
        $project->createTask($this->taskData(['title' => 'Tugas terbuka', 'assignee_ids' => [$user->id], 'reporter_id' => $user->id]));
        $project->createTask($this->taskData(['title' => 'Tugas selesai', 'status' => 'done', 'assignee_ids' => [$user->id], 'reporter_id' => $user->id]));

        $this->actingAs($user)->get('/')->assertOk()->assertSee('Tugas terbuka')->assertDontSee('Tugas selesai');
    }

    public function test_project_list_can_be_filtered(): void
    {
        $spv = User::factory()->supervisor()->create();
        $budi = User::factory()->create(['name' => 'Budi Pemilik']);
        $mine = $this->projectFor($spv, 'AAA');                 // spv's, has an open task
        $mine->update(['name' => 'Absensi Kantor']);
        $mine->createTask($this->taskData(['reporter_id' => $spv->id]));
        $done = $this->projectFor($budi, 'BBB');                // Budi's, all done
        $done->update(['name' => 'Website Lama']);
        $done->createTask($this->taskData(['status' => 'done', 'reporter_id' => $budi->id]));
        $this->projectFor($budi, 'CCC')->update(['name' => 'Gudang Baru']);   // Budi's, no tasks

        $names = fn (array $query) => $this->actingAs($spv)->get('/projects?'.http_build_query($query))
            ->assertOk()->viewData('projects')->pluck('name')->all();

        $this->assertSame(['Absensi Kantor', 'Gudang Baru', 'Website Lama'], $names([]));
        $this->assertSame(['Absensi Kantor'], $names(['q' => 'absensi']));
        $this->assertSame(['Website Lama'], $names(['q' => 'bbb']));
        $this->assertSame(['Gudang Baru', 'Website Lama'], $names(['owner' => $budi->id]));
        $this->assertSame(['Absensi Kantor'], $names(['progress' => 'open']));
        $this->assertSame(['Website Lama'], $names(['progress' => 'finished']));
        $this->assertSame(['Gudang Baru'], $names(['progress' => 'empty']));
        $this->assertSame(['Absensi Kantor'], $names(['membership' => 'mine']));
        $this->assertSame(['Gudang Baru', 'Website Lama'], $names(['membership' => 'others']));

        // Staff only ever see their own projects; the owner list follows.
        $this->actingAs($budi)->get('/projects?membership=others')->assertOk()
            ->assertViewHas('projects', fn ($p) => $p->pluck('name')->all() === ['Gudang Baru', 'Website Lama'])
            ->assertViewHas('owners', fn ($o) => $o->pluck('name')->all() === ['Budi Pemilik'])
            ->assertDontSee('Keanggotaan');
    }

    public function test_member_suggestions_list_only_people_not_yet_in_the_project(): void
    {
        $owner = User::factory()->create(['name' => 'Pemilik']);
        $this->projectFor($owner);
        User::factory()->create(['name' => 'Adi Ariansyah', 'username' => 'adi']);

        $this->actingAs($owner)->get('/projects/TL/settings')->assertOk()
            ->assertViewHas('candidates', fn ($c) => $c->pluck('username')->all() === ['adi']);
    }

    public function test_take_out_cancels_a_task_without_counting_it_as_open_or_done(): void
    {
        $user = User::factory()->create();
        $project = $this->projectFor($user);
        $make = fn (string $title, string $status) => $project->createTask($this->taskData([
            'title' => $title, 'status' => $status, 'assignee_ids' => [$user->id], 'reporter_id' => $user->id, 'due_date' => today()->subDays(3),
        ]));
        $make('Masih jalan', 'todo');
        $make('Sudah beres', 'done');
        $make('Dibatalkan', 'todo');

        // Drag task 3 into the Take Out column (after Done on the board).
        $this->actingAs($user)->patchJson('/projects/TL/tasks/3/move', ['status' => 'take_out', 'order' => [3]])->assertOk();
        $this->assertSame(TaskStatus::TakeOut, Task::where('number', 3)->first()->status);

        $board = $this->get('/projects/TL/board')->assertOk();
        $board->assertSeeInOrder(['To Do', 'In Progress', 'In Review', 'Done', 'Take Out']);

        // Cancelled: not open, not overdue, and left out of progress (1 of 2 done = 50%, not 33%).
        $this->get('/')->assertOk()->assertSee('Masih jalan')->assertDontSee('Dibatalkan')
            ->assertViewHas('stats', fn (array $s) => $s['open'] === 1 && $s['overdue'] === 1)
            ->assertSee('1 dari 2 task selesai');
        $this->get('/projects')->assertOk()->assertSee('50%');
    }
}
