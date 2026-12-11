{{--
    Overlapping avatars of a task's assignees: the first few, then "+N".
    @include('partials.assignees', ['users' => $task->assignees, 'max' => 3, 'names' => true])
    names: also print the names next to the avatars (backlog table).
--}}
@php($max = $max ?? 3)
@php($shown = $users->take($max))
@php($hidden = $users->count() - $shown->count())
<span class="d-inline-flex align-items-center gap-2 mw-100">
    <span class="avatar-stack" title="{{ $users->isEmpty() ? 'Belum di-assign' : $users->pluck('name')->implode(', ') }}">
        @forelse($shown as $user)
            @include('partials.avatar', ['user' => $user])
        @empty
            @include('partials.avatar', ['user' => null])
        @endforelse
        @if($hidden > 0)
            <span class="avatar avatar-more">+{{ $hidden }}</span>
        @endif
    </span>
    @if($names ?? false)
        <span class="small text-truncate {{ $users->isEmpty() ? 'text-muted' : '' }}">
            {{ $users->isEmpty() ? 'Belum di-assign' : $users->pluck('name')->implode(', ') }}
        </span>
    @endif
</span>
