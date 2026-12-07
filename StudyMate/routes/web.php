<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ValidasiController;

// API Proxy Wilayah (Registrasi & Profil)
Route::get('/api/wilayah/provinces', [RegisterController::class, 'getProvinces']);
Route::get('/api/wilayah/regencies/{code?}', [RegisterController::class, 'getRegencies']);

// Guest Only Akses ditolak jika sudah login (Landing Page, Login, Register)
Route::middleware('guest')->group(function () {
    // Halaman awal / Landing Page
    Route::get('/', function (\Illuminate\Http\Request $request) {
        RegisterController::clearRegistrationSession($request);
        return view('index');
    })->name('home');

    // Auth Login
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');

    // Register Wizard
    Route::get('/register', function () {   
        return view('nama');
    })->name('register');
    Route::post('/register/nama', [RegisterController::class, 'namaStore'])->name('register.nama.store');

    Route::get('/prodi', function () {   
        return view('prodi');
    })->name('register.prodi');
    Route::post('/register/prodi', [RegisterController::class, 'prodiStore'])->name('register.prodi.store');

    Route::get('/minat', function () {   
        return view('minat');
    })->name('register.minat');
    Route::post('/register/minat', [RegisterController::class, 'minatStore'])->name('register.minat.store');

    Route::get('/domisili', function () {   
        return view('domisili');
    })->name('register.domisili');
    Route::post('/register/store', [RegisterController::class, 'store'])->name('register.store');
});


// Authenticated Only (Wajib Login) 
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [RecommendationController::class, 'dashboard'])->name('dashboard');

    Route::get('/chat', [ChatController::class, 'index'])->name('chat');
    Route::get('/chat-room/{partner}', [ChatController::class, 'room'])->name('chat-room');
    Route::get('/chat-room/{partner}/messages', [ChatController::class, 'messages'])->name('chat.messages');
    Route::post('/chat-room/{partner}/messages', [ChatController::class, 'send'])->name('chat.messages.send');

    Route::get('/jadwal', [JadwalController::class, 'index'])->name('jadwal');
    Route::post('/jadwal', [JadwalController::class, 'store'])->name('jadwal.store');
    Route::get('/jadwal/search-teman', [JadwalController::class, 'searchTeman'])->name('jadwal.searchTeman');
    Route::post('/jadwal/{jadwal}/respond', [JadwalController::class, 'respond'])->name('jadwal.respond');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/toggle', [NotificationController::class, 'togglePreference'])->name('notifications.toggle');

    Route::get('/jadwal/{jadwal}/validasi', [ValidasiController::class, 'showPhotoForm'])->name('validasi.show');
    Route::post('/jadwal/{jadwal}/validasi', [ValidasiController::class, 'storePhoto'])->name('validasi.store');

    Route::get('/jadwal/{jadwal}/materi', [ValidasiController::class, 'showMateriForm'])->name('materi.show');
    Route::post('/jadwal/{jadwal}/materi', [ValidasiController::class, 'uploadMateri'])->name('materi.upload');

    Route::get('/kuis/{kuis}', [ValidasiController::class, 'showQuiz'])->name('kuis.show');
    Route::post('/kuis/{kuis}/submit', [ValidasiController::class, 'submitQuiz'])->name('kuis.submit');

    Route::get('/history', [ValidasiController::class, 'history'])->name('history.index');

    // Fallback route lama diarahkan ke jadwal agar selalu memilih sesi yang valid
    Route::get('/validasi', fn () => redirect()->route('jadwal'))->name('validasi');
    Route::get('/materi', fn () => redirect()->route('jadwal'))->name('materi');
    Route::get('/kuis', fn () => redirect()->route('jadwal'))->name('kuis');

    Route::get('/profil', [ProfileController::class, 'show'])->name('profil');
    Route::post('/profil', [ProfileController::class, 'update'])->name('profil.update');

    Route::get('/cari', [RecommendationController::class, 'index'])->name('cari');
    Route::get('/rekomendasi/semua', [RecommendationController::class, 'allRecommendations'])->name('rekomendasi.semua');
    Route::get('/hasil', [RecommendationController::class, 'search'])->name('hasil');
});
