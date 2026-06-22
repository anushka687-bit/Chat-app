<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ContactAliasController;
use App\Http\Controllers\DraftController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReactionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TypingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Broadcasting auth endpoint
|--------------------------------------------------------------------------
|
| Required for the Pusher/Reverb client to authorize subscriptions to
| private and presence channels (routes/channels.php). Laravel 12's slim
| bootstrap doesn't register this automatically.
*/
Illuminate\Support\Facades\Broadcast::routes(['middleware' => ['web', 'auth']]);

/*
|--------------------------------------------------------------------------
| Guest routes
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store']);

    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Authenticated routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::redirect('/', '/chats');

    // --- Chats (sidebar + conversation view) ---
    Route::get('/chats', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chats/{chat}', [ChatController::class, 'show'])->name('chat.show');
    Route::post('/users/{user}/start-chat', [ChatController::class, 'startPrivate'])->name('chat.start');
    Route::post('/chats/{chat}/pin', [ChatController::class, 'togglePin'])->name('chat.pin');
    Route::delete('/chats/{chat}', [ChatController::class, 'destroy'])->name('chat.destroy');

    // --- Messages ---
    Route::post('/chats/{chat}/messages', [MessageController::class, 'store'])->name('messages.store');
    Route::put('/messages/{message}', [MessageController::class, 'update'])->name('messages.update');
    Route::delete('/messages/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');
    Route::post('/messages/{message}/forward', [MessageController::class, 'forward'])->name('messages.forward');
    Route::post('/chats/{chat}/messages/seen', [MessageController::class, 'markSeen'])->name('messages.seen');
    Route::get('/chats/{chat}/messages/search', [MessageController::class, 'search'])->name('messages.search');

    // --- Reactions ---
    Route::post('/messages/{message}/reactions', [ReactionController::class, 'store'])->name('reactions.store');
    Route::delete('/messages/{message}/reactions', [ReactionController::class, 'destroy'])->name('reactions.destroy');

    // --- Typing indicators ---
    Route::post('/chats/{chat}/typing/start', [TypingController::class, 'start'])->name('typing.start');
    Route::post('/chats/{chat}/typing/stop', [TypingController::class, 'stop'])->name('typing.stop');

    // --- Drafts ---
    Route::put('/chats/{chat}/draft', [DraftController::class, 'store'])->name('drafts.store');
    Route::delete('/chats/{chat}/draft', [DraftController::class, 'destroy'])->name('drafts.destroy');

    // --- Groups ---
    Route::get('/groups/create', [GroupController::class, 'create'])->name('groups.create');
    Route::post('/groups', [GroupController::class, 'store'])->name('groups.store');
    Route::put('/groups/{chat}', [GroupController::class, 'update'])->name('groups.update');
    Route::post('/groups/{chat}/image', [GroupController::class, 'updateImage'])->name('groups.image');
    Route::post('/groups/{chat}/members/{user}', [GroupController::class, 'addMember'])->name('groups.members.add');
    Route::delete('/groups/{chat}/members/{user}', [GroupController::class, 'removeMember'])->name('groups.members.remove');
    Route::post('/groups/{chat}/leave', [GroupController::class, 'leave'])->name('groups.leave');
    Route::post('/groups/{chat}/admins/{user}', [GroupController::class, 'promoteAdmin'])->name('groups.admins.promote');
    Route::delete('/groups/{chat}/admins/{user}', [GroupController::class, 'demoteAdmin'])->name('groups.admins.demote');
    Route::post('/groups/{chat}/invite', [GroupController::class, 'createInvite'])->name('groups.invite.create');
    Route::get('/groups/join/{token}', [GroupController::class, 'join'])->name('groups.join');
    Route::delete('/groups/{chat}', [GroupController::class, 'destroy'])->name('groups.destroy');

    // --- Profile / contacts / blocking ---
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/theme', [ProfileController::class, 'updateTheme'])->name('profile.theme');
    Route::get('/users/{user}', [ProfileController::class, 'show'])->name('profile.show');

    Route::post('/users/{user}/alias', [ContactAliasController::class, 'store'])->name('contacts.alias.store');
    Route::delete('/users/{user}/alias', [ContactAliasController::class, 'destroy'])->name('contacts.alias.destroy');

    Route::get('/blocked', [BlockController::class, 'index'])->name('blocked.index');
    Route::post('/users/{user}/block', [BlockController::class, 'store'])->name('users.block');
    Route::delete('/users/{user}/block', [BlockController::class, 'destroy'])->name('users.unblock');

    // --- Reporting ---
    Route::post('/users/{user}/report', [ReportController::class, 'reportUser'])->name('report.user');
    Route::post('/messages/{message}/report', [ReportController::class, 'reportMessage'])->name('report.message');

    // --- Search ---
    Route::get('/search', [SearchController::class, 'index'])->name('search');

    /*
    |--------------------------------------------------------------------------
    | Platform Admin routes
    |--------------------------------------------------------------------------
    */
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::post('/users/{user}/suspend', [AdminController::class, 'suspendUser'])->name('users.suspend');
        Route::post('/users/{user}/unsuspend', [AdminController::class, 'unsuspendUser'])->name('users.unsuspend');
        Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');
        Route::get('/groups', [AdminController::class, 'groups'])->name('groups');
        Route::get('/reports', [AdminController::class, 'reports'])->name('reports');
        Route::put('/reports/{report}', [AdminController::class, 'updateReport'])->name('reports.update');
        Route::post('/reports/{report}/remove-message', [AdminController::class, 'removeMessage'])->name('reports.remove-message');
    });
});
