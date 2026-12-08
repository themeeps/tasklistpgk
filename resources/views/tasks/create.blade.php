@extends('layouts.app')
@section('title', 'Buat task')

@section('content')
    @include('partials.project-header')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h2 class="h5 fw-bold mb-3">Buat task</h2>
            <form method="POST" action="{{ route('projects.tasks.store', $project) }}" class="card card-body p-4">
                @include('tasks._form')
                <div class="d-flex gap-2 mt-4">
                    <button class="btn btn-primary">Buat task</button>
                    <a href="{{ url()->previous() === url()->current() ? route('projects.board', $project) : url()->previous() }}" class="btn btn-light">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
