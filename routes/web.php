<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ReviewerController;
use App\Http\Controllers\Admin\AcademicPeriodController;
use App\Http\Controllers\Admin\GelombangController;
use App\Http\Controllers\Admin\JadwalController;
use App\Http\Controllers\Dosen\DashboardController;
use App\Http\Controllers\Dosen\PenilaianController;
use App\Http\Controllers\Dosen\DosenController;
use App\Http\Controllers\MahasiswaSkripsiGdriveController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewerSkripsiGdriveController;
use Illuminate\Support\Facades\Auth;

// Guest routes
Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Change Password routes (authenticated)
Route::middleware(['auth'])->group(function () {
    Route::get('/change-password', [LoginController::class, 'showChangePasswordForm'])->name('change-password');
    Route::post('/change-password', [LoginController::class, 'changePassword'])->name('change-password.store');
    Route::get('/dashboard', function () {
        $user = Auth::user();
        if ($user->hasRole('admin')) {
            return redirect()->route('admin.dashboard');
        } elseif ($user->hasRole('reviewer')) {
            return redirect()->route('reviewer.dashboard');
        } elseif ($user->hasRole('dosen')) {
            return redirect()->route('dosen.dashboard');
        } else {
            return redirect()->route('mahasiswa.dashboard');
        }
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/change-password', [ProfileController::class, 'changePassword'])->name('profile.change-password');
});

// Admin routes
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/users', [AdminController::class, 'manageUsers'])->name('users');
    Route::get('/users/create', [AdminController::class, 'createUser'])->name('users.create');
    Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
    Route::get('/mahasiswa', [AdminController::class, 'mahasiswaList'])->name('mahasiswa.index');
    Route::get('/mahasiswa/import', [AdminController::class, 'importMahasiswa'])->name('mahasiswa.import');
    Route::post('/mahasiswa/import', [AdminController::class, 'importMahasiswaProcess'])->name('mahasiswa.import.process');
    Route::get('/mahasiswa/template', [AdminController::class, 'exportTemplate'])->name('mahasiswa.template');
    Route::get('/mahasiswa/{id}/detail', [AdminController::class, 'mahasiswaDetail'])->name('mahasiswa.detail');
    Route::get('/pendaftaran', [AdminController::class, 'allPendaftaran'])->name('pendaftaran');
    Route::get('/pendaftaran/skripsi/{id}', [AdminController::class, 'showSkripsi'])->name('pendaftaran.skripsi.show');
    Route::get('/pendaftaran/metodologi/{id}', [AdminController::class, 'showMetodologi'])->name('pendaftaran.metodologi.show');

    Route::get('/pendaftaran/{type}/{id}/assign', [AdminController::class, 'showAssignForm'])->name('pendaftaran.assign-form');
    Route::post('/pendaftaran/{type}/{id}/assign', [AdminController::class, 'assignReviewer'])->name('pendaftaran.assign');
    Route::post('/pendaftaran/bulk-assign', [AdminController::class, 'bulkAssign'])->name('pendaftaran.bulk-assign');

    Route::resource('academic-periods', AcademicPeriodController::class);
    Route::get('/academic-periods/{id}/set-active', [AcademicPeriodController::class, 'setActive'])->name('academic-periods.set-active');
    Route::post('/users/{id}/reset-password', [AdminController::class, 'resetPassword'])->name('users.reset-password');
    Route::get('/reviewers/stats', [AdminController::class, 'reviewerStats'])->name('reviewers.stats');
    Route::get('/mahasiswa/{id}/periods', [AdminController::class, 'getMahasiswaPeriods'])->name('admin.mahasiswa.periods');

    // Route::resource('gelombang', GelombangController::class)->only(['index', 'store', 'destroy']);
    Route::resource('gelombang', GelombangController::class)->except(['create', 'show', 'edit']);
    Route::post('/gelombang/{id}/toggle-active', [GelombangController::class, 'toggleActive'])->name('gelombang.toggle-active');

    Route::prefix('jadwal')->name('jadwal.')->group(function () {
        Route::get('/', [JadwalController::class, 'index'])->name('index');

        Route::get('/skripsi/create/{id}', [JadwalController::class, 'createSkripsi'])->name('skripsi.create');
        Route::post('/skripsi/store/{id}', [JadwalController::class, 'storeSkripsi'])->name('skripsi.store');
        Route::get('/skripsi/edit/{id}', [JadwalController::class, 'editSkripsi'])->name('skripsi.edit');
        Route::put('/skripsi/update/{id}', [JadwalController::class, 'updateSkripsi'])->name('skripsi.update');
        Route::delete('/skripsi/destroy/{id}', [JadwalController::class, 'destroySkripsi'])->name('skripsi.destroy');
        Route::post('/skripsi/{id}/unlock', [JadwalController::class, 'unlockSkripsi'])->name('skripsi.unlock');

        Route::get('/metodologi/create/{id}', [JadwalController::class, 'createMetodologi'])->name('metodologi.create');
        Route::post('/metodologi/store/{id}', [JadwalController::class, 'storeMetodologi'])->name('metodologi.store');
        Route::get('/metodologi/edit/{id}', [JadwalController::class, 'editMetodologi'])->name('metodologi.edit');
        Route::put('/metodologi/update/{id}', [JadwalController::class, 'updateMetodologi'])->name('metodologi.update');
        Route::delete('/metodologi/destroy/{id}', [JadwalController::class, 'destroyMetodologi'])->name('metodologi.destroy');
        Route::get('/export-skripsi', [JadwalController::class, 'exportSkripsi'])->name('export-skripsi');
        Route::get('/export-metodologi', [JadwalController::class, 'exportMetodologi'])->name('jadwal.export-metodologi');
        Route::get('/export-template-skripsi', [JadwalController::class, 'exportTemplateSkripsi'])
            ->name('export-template-skripsi');
        Route::post('/import-skripsi', [JadwalController::class, 'importSkripsi'])
            ->name('import-skripsi');
        Route::get('/export-nilai-skripsi', [JadwalController::class, 'exportNilaiSkripsi'])
            ->name('export-nilai-skripsi');
    });

    Route::resource('aspek-penilaian', \App\Http\Controllers\Admin\AspekPenilaianController::class)
        ->except(['create', 'show', 'edit']);
});

// Reviewer routes
Route::middleware(['auth'])->prefix('reviewer')->name('reviewer.')->group(function () {
    Route::get('/dashboard', [ReviewerController::class, 'dashboard'])->name('dashboard');
    Route::get('/history', [ReviewerController::class, 'history'])->name('history');
    Route::get('/skripsi/{id}', [ReviewerController::class, 'reviewSkripsi'])->name('skripsi.review');
    Route::post('/skripsi/{id}/review', [ReviewerController::class, 'submitSkripsiReview'])->name('skripsi.submit');
    Route::post('/skripsi/{id}/approve', [ReviewerController::class, 'approveSkripsi'])->name('skripsi.approve');
    Route::post('/skripsi/{id}/reject', [ReviewerController::class, 'rejectSkripsi'])->name('skripsi.reject');
    Route::get('/metodologi/{id}', [ReviewerController::class, 'reviewMetodologi'])->name('metodologi.review');
    Route::post('/metodologi/{id}/review', [ReviewerController::class, 'submitMetodologiReview'])->name('metodologi.submit');
    Route::post('/metodologi/{id}/approve', [ReviewerController::class, 'approveMetodologi'])->name('metodologi.approve');
    Route::post('/metodologi/{id}/reject', [ReviewerController::class, 'rejectMetodologi'])->name('metodologi.reject');
    Route::get('/skripsi-gdrive/{id}', [ReviewerSkripsiGdriveController::class, 'review'])
        ->name('skripsi-gdrive.review');
    Route::post('/skripsi-gdrive/{id}/review', [ReviewerSkripsiGdriveController::class, 'submitReview'])
        ->name('skripsi-gdrive.submit');
});

// Mahasiswa routes
Route::middleware(['auth'])->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
    Route::get('/dashboard', [MahasiswaController::class, 'dashboard'])->name('dashboard');
    Route::get('/daftar-skripsi', [MahasiswaController::class, 'daftarSkripsi'])->name('daftar-skripsi');
    Route::post('/daftar-skripsi', [MahasiswaController::class, 'storeSkripsi'])->name('store-skripsi');
    Route::get('/daftar-metodologi', [MahasiswaController::class, 'daftarMetodologi'])->name('daftar-metodologi');
    Route::post('/daftar-metodologi', [MahasiswaController::class, 'storeMetodologi'])->name('store-metodologi');
    Route::get('/skripsi/{id}', [MahasiswaController::class, 'showSkripsi'])->name('show-skripsi');
    Route::get('/metodologi/{id}', [MahasiswaController::class, 'showMetodologi'])->name('show-metodologi');
    Route::get('/edit-skripsi/{id}', [MahasiswaController::class, 'editSkripsi'])->name('edit-skripsi');
    Route::put('/update-skripsi/{id}', [MahasiswaController::class, 'updateSkripsi'])->name('update-skripsi');
    Route::get('/feedback/{id}/detail', [MahasiswaController::class, 'detailFeedback'])->name('mahasiswa.detail.feedback');
    Route::get('/penilaian/{id}/detail', [MahasiswaController::class, 'detailPenilaian'])->name('mahasiswa.detail.penilaian');
    Route::get('/daftar-skripsi-gdrive', [MahasiswaSkripsiGdriveController::class, 'create'])
        ->name('skripsi-gdrive.create');
    Route::post('/daftar-skripsi-gdrive', [MahasiswaSkripsiGdriveController::class, 'store'])
        ->name('skripsi-gdrive.store');
    Route::get('/edit-skripsi-gdrive/{id}', [MahasiswaSkripsiGdriveController::class, 'edit'])
        ->name('skripsi-gdrive.edit');
    Route::put('/update-skripsi-gdrive/{id}', [MahasiswaSkripsiGdriveController::class, 'update'])
        ->name('skripsi-gdrive.update');

    Route::get('/riwayat', [MahasiswaController::class, 'history'])->name('history');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
});

Route::middleware(['auth'])->prefix('dosen')->name('dosen.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/penilaian', [PenilaianController::class, 'index'])->name('penilaian.index');
    Route::get('/penilaian/{id}/create', [PenilaianController::class, 'create'])->name('penilaian.create');
    Route::post('/penilaian/{id}/store', [PenilaianController::class, 'store'])->name('penilaian.store');
    Route::get('/penilaian/{id}/show', [PenilaianController::class, 'show'])->name('penilaian.show');
    Route::get('/penilaian/{id}/feedback', [PenilaianController::class, 'feedback'])->name('penilaian.feedback');
    Route::post('/penilaian/{id}/feedback', [PenilaianController::class, 'storeFeedback'])->name('penilaian.feedback.store');
    Route::get('/jadwal', [PenilaianController::class, 'jadwal'])->name('penilaian.jadwal');
    Route::get('/penilaian/{jadwalId}/kumulatif', [PenilaianController::class, 'getKumulatif'])
        ->name('penilaian.kumulatif');
    Route::post('/penilaian/{jadwalId}/kunci', [PenilaianController::class, 'kunciPenilaian'])
        ->name('penilaian.kunci');
});
