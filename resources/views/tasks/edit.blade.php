@extends('layouts.app')
@section('title', 'Edit '.$task->key_label)

@section('content')
    @include('partials.project-header')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h2 class="h5 fw-bold mb-3">Edit <span class="task-key fs-6">{{ $task->key_label }}</span></h2>
            <form method="POST" action="{{ route('projects.tasks.update', [$project, $task]) }}" class="card card-body p-4">
                @method('PUT')
                @include('tasks._form')
                <div class="d-flex gap-2 mt-4">
                    <button class="btn btn-primary">Simpan</button>
                    <a href="{{ route('projects.tasks.show', [$project, $task]) }}" class="btn btn-light">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
