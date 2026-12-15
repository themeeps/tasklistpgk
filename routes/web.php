<?php

use App\Http\Controllers\Admin\CategoryCodeController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    // No public sign-up: accounts are created by a superadmin under /users.
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/tasks', [DashboardController::class, 'tasks'])->name('dashboard.tasks');

    // Every user changes their own password.
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->middleware('throttle:6,1')->name('password.update');

    // User & role management (superadmin only).
    Route::middleware('can:manage-users')->prefix('/users')->name('users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/create', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
        Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
        Route::patch('/{user}/role', [UserController::class, 'updateRole'])->name('role');
    });

    // Category codes for new projects (superadmin only).
    Route::middleware('can:manage-users')->prefix('/category-codes')->name('category-codes.')->group(function () {
        Route::get('/', [CategoryCodeController::class, 'index'])->name('index');
        Route::post('/', [CategoryCodeController::class, 'store'])->name('store');
        Route::put('/{categoryCode}', [CategoryCodeController::class, 'update'])->name('update');
        Route::delete('/{categoryCode}', [CategoryCodeController::class, 'destroy'])->name('destroy');
    });

    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');

    // Everything inside a project needs ProjectPolicy::view (members, or managers/supervisors); tasks and comments
    // are looked up through their parent, so /projects/A/tasks/5 never finds project B's task 5.
    Route::prefix('/projects/{project}')
        ->name('projects.')
        ->middleware('can:view,project')
        ->scopeBindings()
        ->group(function () {
            Route::get('/', [ProjectController::class, 'show'])->name('show');
            Route::get('/settings', [ProjectController::class, 'edit'])->name('edit');
            Route::put('/', [ProjectController::class, 'update'])->name('update');
            Route::delete('/', [ProjectController::class, 'destroy'])->name('destroy');
            Route::post('/members', [ProjectController::class, 'addMember'])->name('members.store');
            Route::delete('/members/{user}', [ProjectController::class, 'removeMember'])
                ->withoutScopedBindings()->name('members.destroy');

            Route::get('/board', [TaskController::class, 'board'])->name('board');

            Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
            // Creating and editing tasks: members, managers and supervisors (ProjectPolicy::work).
            Route::middleware('can:work,project')->group(function () {
                Route::get('/tasks/create', [TaskController::class, 'create'])->name('tasks.create');
                Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
                Route::get('/tasks/{task}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
                Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
                Route::patch('/tasks/{task}/move', [TaskController::class, 'move'])->name('tasks.move');
                Route::put('/tasks/{task}/notes', [TaskController::class, 'updateNotes'])->name('tasks.notes.update');
            });

            // After /tasks/create, so "create" is not read as a task number.
            Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
            Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

            Route::post('/tasks/{task}/comments', [CommentController::class, 'store'])->name('tasks.comments.store');
            Route::delete('/tasks/{task}/comments/{comment}', [CommentController::class, 'destroy'])->name('tasks.comments.destroy');
        });
});
