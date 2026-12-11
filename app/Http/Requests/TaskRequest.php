<?php

namespace App\Http\Requests;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\TaskType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TaskRequest extends FormRequest
{
    /** Access is checked by the route's "can:view,project" middleware. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $project = $this->route('project');

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            'type' => ['required', Rule::enum(TaskType::class)],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'status' => ['required', Rule::enum(TaskStatus::class)],
            // Tasks can only be assigned to members of this project.
            'assignee_ids' => ['nullable', 'array', 'max:50'],
            'assignee_ids.*' => [
                'integer', 'distinct',
                Rule::exists('project_user', 'user_id')->where('project_id', $project->id),
            ],
            'due_date' => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul',
            'description' => 'deskripsi',
            'type' => 'tipe',
            'priority' => 'prioritas',
            'assignee_ids' => 'assignee',
            'assignee_ids.*' => 'assignee',
            'due_date' => 'tenggat',
        ];
    }
}
