@extends('layouts.app')
@section('title', $task->key_label.' '.$task->title)

@section('content')
    @include('partials.project-header')

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        @include('partials.type-icon', ['type' => $task->type])
                        <span class="task-key">{{ $task->key_label }}</span>
                        <span class="text-muted small">· {{ $task->type->label() }}</span>
                    </div>
                    <h2 class="h3 fw-bold mb-3" style="letter-spacing:-0.01em">{{ $task->title }}</h2>
                    <div class="d-flex flex-wrap gap-2 mb-4">
                        @include('partials.status-badge', ['status' => $task->status])
                        @include('partials.priority-pill', ['priority' => $task->priority])
                        @if($task->isOverdue())
                            <span class="pill pill-danger"><i class="bi bi-alarm"></i> Lewat tenggat</span>
                        @endif
                    </div>

                    <h3 class="h6 fw-semibold text-muted text-uppercase small mb-2">Deskripsi</h3>
                    @if($task->description)
                        <div class="description-body">{{ $task->description }}</div>
                    @else
                        <p class="text-muted fst-italic mb-0">Tidak ada deskripsi.</p>
                    @endif
                </div>
            </div>

            <div class="row g-4">
            <div class="col-md-6">
            <div class="card h-100" id="comments">
                <div class="card-header fw-semibold">
                    <i class="bi bi-chat-dots me-1"></i> Komentar <span class="pill pill-secondary ms-1">{{ $task->comments->count() }}</span>
                </div>
                <div class="card-body p-4">
                    @forelse($task->comments as $comment)
                        <div class="d-flex gap-3 mb-3">
                            @include('partials.avatar', ['user' => $comment->user, 'size' => 'lg'])
                            <div class="flex-grow-1" style="min-width:0">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="fw-semibold small">{{ $comment->user->name }}</span>
                                    <span class="small text-muted" title="{{ $comment->created_at->translatedFormat('d M Y H:i') }}">{{ $comment->created_at->diffForHumans() }}</span>
                                    @can('delete', $comment)
                                        <form method="POST" action="{{ route('projects.tasks.comments.destroy', [$project, $task, $comment]) }}" class="ms-auto" data-confirm="Hapus komentar ini?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-link text-muted p-0" title="Hapus komentar" aria-label="Hapus komentar"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endcan
                                </div>
                                <div class="comment-bubble description-body small">{{ $comment->body }}</div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small">Belum ada komentar. Mulai diskusi di bawah.</p>
                    @endforelse

                    <form method="POST" action="{{ route('projects.tasks.comments.store', [$project, $task]) }}" class="d-flex gap-3 mt-4">
                        @csrf
                        @include('partials.avatar', ['user' => auth()->user(), 'size' => 'lg'])
                        <div class="flex-grow-1">
                            <textarea name="body" rows="3" required maxlength="5000" class="form-control @error('body') is-invalid @enderror" placeholder="Tulis komentar..." aria-label="Komentar">{{ old('body') }}</textarea>
                            @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <button class="btn btn-primary btn-sm mt-2"><i class="bi bi-send me-1"></i> Kirim</button>
                        </div>
                    </form>
                </div>
            </div>
            </div>

            {{-- One shared note per task: progress, blockers, links. Editable by whoever may edit the task. --}}
            <div class="col-md-6">
            <div class="card h-100" id="notes">
                <div class="card-header fw-semibold d-flex align-items-center gap-2">
                    <span><i class="bi bi-journal-text me-1"></i> Catatan</span>
                    @if($task->notes_updated_at)
                        <span class="ms-auto small text-muted fw-normal text-truncate"
                              title="{{ $task->notes_updated_at->translatedFormat('d M Y H:i') }}">
                            Diubah {{ $task->notesEditor->name }} · {{ $task->notes_updated_at->diffForHumans() }}
                        </span>
                    @endif
                </div>
                <div class="card-body p-4">
                    @can('work', $project)
                        <form method="POST" action="{{ route('projects.tasks.notes.update', [$project, $task]) }}">
                            @csrf @method('PUT')
                            <textarea name="notes" rows="8" maxlength="20000" aria-label="Catatan"
                                      class="form-control @error('notes') is-invalid @enderror"
                                      placeholder="Catatan untuk task ini: progres, kendala, link penting, ...">{{ old('notes', $task->notes) }}</textarea>
                            @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="d-flex align-items-center gap-2 mt-2">
                                <button class="btn btn-primary btn-sm"><i class="bi bi-check2 me-1"></i> Simpan catatan</button>
                                <span class="small text-muted">Bisa dilihat semua anggota project.</span>
                            </div>
                        </form>
                    @elseif($task->notes)
                        <div class="description-body small">{{ $task->notes }}</div>
                    @else
                        <p class="text-muted small mb-0">Belum ada catatan.</p>
                    @endcan

                    {{-- Who changed the note, and which lines: + added, - removed (compared with the version before). --}}
                    @if($noteHistory->isNotEmpty())
                        <div class="note-history mt-4">
                            <h3 class="h6 fw-semibold text-muted text-uppercase small mb-3">
                                Riwayat perubahan <span class="pill pill-secondary ms-1">{{ $noteHistoryTotal }}</span>
                            </h3>
                            @foreach($noteHistory as ['revision' => $revision, 'changes' => $changes])
                                <div class="note-revision">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        @include('partials.avatar', ['user' => $revision->user])
                                        <span class="fw-semibold small">{{ $revision->user->name }}</span>
                                        <span class="small text-muted" title="{{ $revision->created_at->translatedFormat('d M Y H:i') }}">{{ $revision->created_at->diffForHumans() }}</span>
                                    </div>
                                    @if($revision->body === null)
                                        <div class="small text-muted fst-italic">Mengosongkan catatan.</div>
                                    @endif
                                    @if($changes)
                                        <div class="note-diff">
                                            @foreach($changes as $change)
                                                <div class="note-diff-line {{ $change['type'] === '+' ? 'added' : 'removed' }}">
                                                    <span class="note-diff-sign" aria-label="{{ $change['type'] === '+' ? 'ditambah' : 'dihapus' }}">{{ $change['type'] }}</span>{{ $change['line'] === '' ? ' ' : $change['line'] }}
                                                </div>
                                            @endforeach
                                        </div>
                                    @elseif($revision->body !== null)
                                        <div class="small text-muted fst-italic">Hanya mengubah spasi atau baris kosong.</div>
                                    @endif
                                </div>
                            @endforeach
                            @if($noteHistoryTotal > $noteHistory->count())
                                <p class="small text-muted mb-0">{{ $noteHistory->count() }} perubahan terakhir ditampilkan.</p>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
            </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="d-flex gap-2 mb-3">
                @can('work', $project)
                    <a href="{{ route('projects.tasks.edit', [$project, $task]) }}" class="btn btn-primary flex-grow-1"><i class="bi bi-pencil me-1"></i> Edit task</a>
                @endcan
                @can('delete', $task)
                    <form method="POST" action="{{ route('projects.tasks.destroy', [$project, $task]) }}" data-confirm="Hapus task {{ $task->key_label }}?">
                        @csrf @method('DELETE')
                        <button class="btn btn-outline-danger" title="Hapus task" aria-label="Hapus task"><i class="bi bi-trash"></i></button>
                    </form>
                @endcan
            </div>

            <div class="card">
                <div class="card-header fw-semibold">Detail</div>
                <dl class="card-body detail-list mb-0 small">
                    <dt>Assignee</dt>
                    <dd class="d-flex flex-column gap-2">
                        @forelse($task->assignees as $assignee)
                            <span class="d-flex align-items-center gap-2">@include('partials.avatar', ['user' => $assignee]) {{ $assignee->name }}</span>
                        @empty
                            <span class="d-flex align-items-center gap-2">@include('partials.avatar', ['user' => null]) <span class="text-muted">Belum di-assign</span></span>
                        @endforelse
                    </dd>

                    <dt>Reporter</dt>
                    <dd class="d-flex align-items-center gap-2">@include('partials.avatar', ['user' => $task->reporter]) {{ $task->reporter->name }}</dd>

                    <dt>Tenggat</dt>
                    <dd class="{{ $task->isOverdue() ? 'text-danger fw-semibold' : '' }}">
                        <i class="bi bi-calendar-event me-1"></i>{{ $task->due_date?->translatedFormat('d F Y') ?? 'Tidak ada' }}
                    </dd>

                    <dt>Dibuat</dt>
                    <dd>{{ $task->created_at->translatedFormat('d M Y, H:i') }}</dd>

                    <dt>Diperbarui</dt>
                    <dd class="mb-0">{{ $task->updated_at->diffForHumans() }}</dd>
                </dl>
            </div>
        </div>
    </div>
@endsection
