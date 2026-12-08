{{-- @include('partials.avatar', ['user' => $user, 'size' => 'lg']) --}}
@if($user)
    <span class="avatar {{ ($size ?? null) === 'lg' ? 'avatar-lg' : '' }}" style="background: {{ $user->avatarColor() }}" title="{{ $user->name }}">{{ $user->initials() }}</span>
@else
    <span class="avatar avatar-empty {{ ($size ?? null) === 'lg' ? 'avatar-lg' : '' }}" title="Belum di-assign"><i class="bi bi-person"></i></span>
@endif
