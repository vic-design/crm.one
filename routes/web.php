<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\ClientAttachmentsController;
use App\Http\Controllers\ClientCommentsController;
use App\Http\Controllers\ClientDetailTypesController;
use App\Http\Controllers\ClientsController;
use App\Http\Controllers\RolesController;
use App\Http\Controllers\TagsController;
use App\Http\Controllers\TaskAttachmentsController;
use App\Http\Controllers\TaskCommentsController;
use App\Http\Controllers\TasksController;
use App\Http\Controllers\TaskWorklogsController;
use App\Http\Controllers\UsersController;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'Welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::prefix('management')->name('management.')
        ->middleware(EnsureUserIsAdmin::class)
        ->group(function () {
            Route::resource('users', UsersController::class)->except(['create', 'edit']);
            Route::resource('roles', RolesController::class)->except(['create', 'edit', 'show']);
            Route::prefix('roles')->name('roles.')->group(function () {
                Route::post('attach', [RolesController::class, 'attach'])->name('attach');
                Route::post('detach', [RolesController::class, 'detach'])->name('detach');
            });
            Route::get('activity-log', [ActivityLogController::class, 'index'])->name('activity-log.index');
            Route::get('activity-log/export/{format}', [ActivityLogController::class, 'export'])->name('activity-log.export');
            Route::resource('client-detail-types', ClientDetailTypesController::class)
                ->middleware('can:manage client detail types');
        });

    Route::resource('tags', TagsController::class)->except(['create', 'edit']);

    Route::resource('clients', ClientsController::class)->except(['create', 'edit']);
    Route::post('clients/{client}/comments', [ClientCommentsController::class, 'store'])->name('clients.comments.store');
    Route::post('clients/{client}/attachments', [ClientAttachmentsController::class, 'store'])->name('clients.attachments.store');
    Route::delete('comments/{comment}', [ClientCommentsController::class, 'destroy'])->name('clients.comments.destroy');
    Route::delete('attachments/{media}', [ClientAttachmentsController::class, 'destroy'])->name('clients.attachments.destroy');

    Route::resource('tasks', TasksController::class)->except(['create', 'edit']);
    Route::patch('tasks/{task}/status', [TasksController::class, 'status'])->name('tasks.status');
    Route::patch('tasks/{task}/assignee', [TasksController::class, 'assignee'])->name('tasks.assignee');
    Route::post('tasks/{task}/observe', [TasksController::class, 'observe'])->name('tasks.observe');
    Route::delete('tasks/{task}/observe', [TasksController::class, 'unobserve'])->name('tasks.unobserve');

    Route::post('tasks/{task}/comments', [TaskCommentsController::class, 'store'])->name('tasks.comments.store');
    Route::delete('task-comments/{comment}', [TaskCommentsController::class, 'destroy'])->name('tasks.comments.destroy');
    Route::post('tasks/{task}/worklogs', [TaskWorklogsController::class, 'store'])->name('tasks.worklogs.store');
    Route::delete('task-worklogs/{worklog}', [TaskWorklogsController::class, 'destroy'])->name('tasks.worklogs.destroy');
    Route::post('tasks/{task}/attachments', [TaskAttachmentsController::class, 'store'])->name('tasks.attachments.store');
    Route::delete('task-attachments/{media}', [TaskAttachmentsController::class, 'destroy'])->name('tasks.attachments.destroy');
    Route::patch('tasks/{task}/observers', [TasksController::class, 'observers'])->name('tasks.observers');
    Route::patch('task-comments/{comment}', [TaskCommentsController::class, 'update'])->name('tasks.comments.update');
    Route::patch('task-worklogs/{worklog}', [TaskWorklogsController::class, 'update'])->name('tasks.worklogs.update');

    Route::prefix('api')->name('api.')->group(function () {
        Route::get('/tags', [TagsController::class, 'all'])->name('tags.all');
        Route::get('/roles', [RolesController::class, 'all'])->name('roles.all');
        Route::get('clients/{client}/edit-data', [ClientsController::class, 'editData'])
            ->name('clients.edit-data')
            ->middleware('can:view,client');
        Route::get('users/{user}/edit-data', [UsersController::class, 'editData'])
            ->name('users.edit-data')
            ->middleware('auth');
    });
});

require __DIR__.'/settings.php';
