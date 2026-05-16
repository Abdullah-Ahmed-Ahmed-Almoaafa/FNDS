<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\MessageController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BatchController;
use App\Http\Controllers\BatchSearchController;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\LocalModelController;

// ========================================
// المسارات العامة (بدون تسجيل دخول)
// ========================================
Route::get('/', function () {
    // ✅ إذا كان المستخدم مسجلاً دخوله، نرسله للمحادثات فوراً
    if (Auth::check()) {
        return redirect()->route('chats.index');
    }

    // وإلا نعرض صفحة الهبوط للزائرين
    return inertia('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => app()->version(),
        'phpVersion' => PHP_VERSION,
    ]);
})->name('home');

// ========================================
// مسارات Jetstream الافتراضية
// (تُدار تلقائياً بواسطة Fortify + Jetstream)
// ========================================

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {

    // ----------------------------------------
    // Dashboard
    // ----------------------------------------
    Route::get('/dashboard', function () {
        return redirect()->route('chats.index');
    })->name('dashboard');

    // ========================================
    // مسارات المحادثات (Chats)
    // ========================================
    Route::prefix('chats')->name('chats.')->group(function () {
        Route::get('/', [ChatController::class, 'index'])->name('index');
        Route::post('/', [ChatController::class, 'store'])->name('store');
        Route::get('/{chat}', [ChatController::class, 'show'])->name('show');
        Route::patch('/{chat}', [ChatController::class, 'update'])->name('update');
        Route::delete('/{chat}', [ChatController::class, 'delete'])->name('delete');
        Route::post('/{chat}/pin', [ChatController::class, 'togglePin'])->name('pin');
        Route::post('/{chat}/archive', [ChatController::class, 'toggleArchive'])->name('archive');
    });

    // ========================================
    // مسارات الرسائل (Messages)
    // ========================================
    Route::prefix('chats/{chat}/messages')->name('messages.')->group(function () {
        Route::post('/', [MessageController::class, 'store'])->name('store');
    });

    // ========================================
    // مسارات التحليل (Analysis)
    // ========================================
    Route::prefix('messages/{message}')->name('analysis.')->group(function () {
        Route::get('/analysis', [MessageController::class, 'getAnalysis'])->name('show');
        Route::post('/reanalyze', [MessageController::class, 'reanalyze'])->name('reanalyze');
    });

    // ========================================
    // مسارات تحليل الدفعات (Batch CSV)
    // ========================================
    Route::prefix('batch-search')->name('batch.')->group(function () {
        Route::get('/', [BatchSearchController::class, 'index'])->name('search');
        Route::post('/upload', [BatchSearchController::class, 'upload'])->name('upload');
        Route::post('/search', [BatchSearchController::class, 'search'])->name('process');
    });

// ========================================
// صفحة المحلل المحلي (مستقلة)
// ========================================
Route::prefix('local-model')->name('local-model.')->group(function () {
    Route::get('/', [LocalModelController::class, 'index'])->name('index');
    Route::post('/upload', [LocalModelController::class, 'upload'])->name('upload');
    Route::post('/analyze', [LocalModelController::class, 'analyze'])->name('analyze');
    Route::post('/analyze-batch', [LocalModelController::class, 'analyzeBatch'])->name('analyzeBatch');
    Route::post('/analyze-online', [LocalModelController::class, 'analyzeOnline'])->name('analyzeOnline');
});
    
});