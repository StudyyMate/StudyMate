<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\Kuis;
use App\Models\User;
use App\Services\GeminiQuizService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ValidasiController extends Controller
{
    /**
     * Pastikan user yang login adalah peserta sesi belajar yang sudah disetujui.
     */
    protected function authorizeSession(Jadwal $jadwal): void
    {
        $userId = Auth::id();
        $isParticipant = $jadwal->id_pembuat === $userId || $jadwal->id_teman === $userId;

        abort_unless($isParticipant, 403, 'Anda tidak memiliki akses ke sesi belajar ini.');
        abort_unless(
            in_array($jadwal->status_jadwal, ['accepted', 'disetujui'], true),
            403,
            'Sesi belajar belum disetujui.'
        );
    }

    /**
     * Tampilkan halaman Kamera Real-Time untuk Validasi Foto Dokumentasi (FR-09).
     * Foto hanya boleh diunggah 1 kali per sesi; jika sudah tervalidasi, alihkan ke History.
     */
    public function showPhotoForm(Jadwal $jadwal): View|RedirectResponse
    {
        $this->authorizeSession($jadwal);

        if ($jadwal->status_validasi === 'tervalidasi') {
            return redirect()->route('history.index')
                ->with('info', 'Foto dokumentasi untuk sesi ini sudah diunggah dan hanya dapat dilakukan 1 kali.');
        }

        $jadwal->load(['pembuat', 'teman', 'kuisList']);

        $partner = $jadwal->id_pembuat === Auth::id() ? $jadwal->teman : $jadwal->pembuat;
        $sudahValidasi = false;

        return view('validasifoto', compact('jadwal', 'partner', 'sudahValidasi'));
    }

    /**
     * Simpan foto dokumentasi real-time bersama (1 foto untuk kedua peserta, maksimal 1 kali upload).
     * Saat sesi tervalidasi, KEDUA peserta (pembuat & teman) otomatis tervalidasi dan
     * masing-masing mendapat +1 streak.
     */
    public function storePhoto(Request $request, Jadwal $jadwal): JsonResponse|RedirectResponse
    {
        $this->authorizeSession($jadwal);

        // Tolak unggahan ulang jika foto dokumentasi sudah pernah diunggah
        if ($jadwal->status_validasi === 'tervalidasi') {
            $msg = 'Foto dokumentasi untuk sesi ini sudah diunggah dan tidak dapat diunggah ulang.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success'  => false,
                    'message'  => $msg,
                    'redirect' => route('history.index'),
                ], 422);
            }

            return redirect()->route('history.index')->with('info', $msg);
        }

        $jadwal->load(['pembuat', 'teman']);

        $request->validate([
            'foto' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ], [
            'foto.required' => 'Foto dokumentasi wajib diambil dari kamera.',
            'foto.image'    => 'File dokumentasi harus berupa gambar.',
            'foto.max'      => 'Ukuran foto maksimal 5 MB.',
        ]);

        $path = $request->file('foto')->store('validasi', 'public');

        $jadwal->update([
            'foto_realtime'   => $path,
            'status_validasi' => 'tervalidasi',
        ]);

        // Foto dokumentasi bersama => kedua peserta mendapat +1 streak (hanya 1 kali per sesi)
        if ($jadwal->pembuat) {
            $jadwal->pembuat->increment('streak', 1);
        }
        if ($jadwal->teman && $jadwal->teman->id_user !== $jadwal->id_pembuat) {
            $jadwal->teman->increment('streak', 1);
        }

        $message = 'Foto dokumentasi tersimpan! Sesi tervalidasi untuk kamu & teman belajarmu (+1 streak).';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'           => true,
                'already_validated' => false,
                'streak_added'      => 1,
                'foto_url'          => asset('storage/' . $path),
                'message'           => $message,
                'redirect'          => route('history.index'),
            ]);
        }

        return redirect()->route('history.index')->with('success', $message);
    }

    /**
     * Tampilkan halaman Upload Materi (khusus Dokumen PDF/DOC/DOCX maks 5 MB).
     * Materi & kuis bersifat individual per peserta.
     */
    public function showMateriForm(Jadwal $jadwal): View
    {
        $this->authorizeSession($jadwal);
        $jadwal->load(['pembuat', 'teman', 'kuisList']);

        $userId = (int) Auth::id();
        $partner = $jadwal->id_pembuat === $userId ? $jadwal->teman : $jadwal->pembuat;
        $existingKuis = $jadwal->kuisForUser($userId);

        return view('materi', compact('jadwal', 'partner', 'existingKuis'));
    }

    /**
     * Proses upload materi per user -> generate 10 soal JSON khusus untuk user yang login.
     */
    public function uploadMateri(Request $request, Jadwal $jadwal, GeminiQuizService $geminiService): JsonResponse|RedirectResponse
    {
        $this->authorizeSession($jadwal);
        $userId = (int) Auth::id();
        $existingKuis = $jadwal->kuisForUser($userId);

        if ($existingKuis && $existingKuis->status_pengerjaan === 'selesai') {
            $msg = 'Kuis kamu untuk sesi belajar ini sudah selesai dikerjakan. Lihat hasilnya di halaman History.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success'  => false,
                    'message'  => $msg,
                    'redirect' => route('history.index'),
                ], 422);
            }

            return redirect()->route('history.index')->with('info', $msg);
        }

        $request->validate([
            'materi' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ], [
            'materi.required' => 'Pilih berkas materi terlebih dahulu.',
            'materi.file'     => 'Berkas materi tidak valid.',
            'materi.mimes'    => 'Format materi harus berupa PDF, DOC, atau DOCX.',
            'materi.max'      => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $generated = $geminiService->generateQuizFromFile(
                $request->file('materi'),
                'Kuis ' . $jadwal->nama_jadwal
            );
        } catch (\Throwable $e) {
            $errMsg = $e->getMessage() ?: 'Gagal memuat validasi data, silahkan coba lagi.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $errMsg,
                ], 422);
            }

            return back()->withErrors(['materi' => $errMsg]);
        }

        $kuis = Kuis::updateOrCreate(
            [
                'id_user'   => $userId,
                'id_jadwal' => $jadwal->id_jadwal,
            ],
            [
                'judul_kuis'        => $generated['judul_kuis'],
                'data_soal'         => $generated['soal'],
                'jawaban_pengguna'  => null,
                'skor'              => null,
                'status_pengerjaan' => 'belum',
                'tanggal_selesai'   => null,
            ]
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'    => true,
                'judul_kuis' => $kuis->judul_kuis,
                'total_soal' => count($generated['soal']),
                'redirect'   => route('kuis.show', $kuis),
            ]);
        }

        return redirect()->route('kuis.show', $kuis);
    }

    /**
     * Tampilkan halaman pengerjaan kuis 10 soal milik user yang sedang login.
     */
    public function showQuiz(Kuis $kuis): View
    {
        $kuis->load(['jadwal.pembuat', 'jadwal.teman', 'user']);
        $userId = (int) Auth::id();

        // Kuis bersifat individual per user
        abort_unless($kuis->id_user === $userId, 403, 'Anda tidak memiliki akses ke kuis ini.');

        $jadwal = $kuis->jadwal;
        $partner = null;
        if ($jadwal) {
            $partner = $jadwal->id_pembuat === $userId ? $jadwal->teman : $jadwal->pembuat;
        }

        $isCompleted = $kuis->status_pengerjaan === 'selesai';
        $rawQuestions = is_array($kuis->data_soal) ? $kuis->data_soal : [];

        $questionsForClient = array_map(function ($q) use ($isCompleted) {
            $item = [
                'topic'  => $q['topic'] ?? 'Materi Belajar',
                'weight' => $q['weight'] ?? 'Sedang',
                'text'   => $q['text'] ?? '',
                'code'   => $q['code'] ?? null,
                'opts'   => $q['opts'] ?? [],
            ];
            if ($isCompleted) {
                $item['ans'] = (int) ($q['ans'] ?? 0);
            }
            return $item;
        }, $rawQuestions);

        return view('kuis', compact('kuis', 'jadwal', 'partner', 'isCompleted', 'questionsForClient'));
    }

    /**
     * Evaluasi jawaban kuis milik user yang sedang login di server, simpan skor,
     * dan tambahkan streak khusus ke user tersebut berdasarkan nilai kuisnya.
     */
    public function submitQuiz(Request $request, Kuis $kuis): JsonResponse
    {
        $userId = (int) Auth::id();
        abort_unless($kuis->id_user === $userId, 403, 'Anda tidak memiliki akses ke kuis ini.');

        $questions = is_array($kuis->data_soal) ? $kuis->data_soal : [];
        $total = count($questions);

        if ($kuis->status_pengerjaan === 'selesai') {
            $savedAnswers = is_array($kuis->jawaban_pengguna) ? $kuis->jawaban_pengguna : [];
            $correct = 0;
            foreach ($questions as $idx => $q) {
                if (isset($savedAnswers[$idx]) && $savedAnswers[$idx] !== null && (int) $savedAnswers[$idx] === (int) ($q['ans'] ?? -1)) {
                    $correct++;
                }
            }

            return response()->json([
                'success'      => true,
                'already_done' => true,
                'correct'      => $correct,
                'total'        => $total,
                'skor'         => (int) $kuis->skor,
                'bonus_streak' => Kuis::calculateStreakBonus((int) $kuis->skor),
                'total_streak' => (int) Auth::user()->streak,
                'history_url'  => route('history.index'),
            ]);
        }

        $validated = $request->validate([
            'answers'   => ['required', 'array'],
            'answers.*' => ['nullable', 'integer', 'min:0', 'max:3'],
        ]);

        $submittedAnswers = $validated['answers'];
        $normalizedAnswers = [];
        $correct = 0;

        foreach ($questions as $idx => $q) {
            $ans = array_key_exists($idx, $submittedAnswers) && $submittedAnswers[$idx] !== null
                ? (int) $submittedAnswers[$idx]
                : null;
            $normalizedAnswers[$idx] = $ans;

            if ($ans !== null && $ans === (int) ($q['ans'] ?? -1)) {
                $correct++;
            }
        }

        $skor = $total > 0 ? (int) round(($correct / $total) * 100) : 0;
        $bonusStreak = Kuis::calculateStreakBonus($skor);

        $kuis->update([
            'jawaban_pengguna'  => $normalizedAnswers,
            'skor'              => $skor,
            'status_pengerjaan' => 'selesai',
            'tanggal_selesai'   => now(),
        ]);

        /** @var User $currentUser */
        $currentUser = Auth::user();
        if ($bonusStreak > 0) {
            $currentUser->increment('streak', $bonusStreak);
            $currentUser->refresh();
        }

        return response()->json([
            'success'      => true,
            'already_done' => false,
            'correct'      => $correct,
            'total'        => $total,
            'skor'         => $skor,
            'bonus_streak' => $bonusStreak,
            'total_streak' => (int) $currentUser->streak,
            'history_url'  => route('history.index'),
        ]);
    }

    /**
     * Tampilkan halaman History Pembelajaran (foto bersama & nilai kuis masing-masing user).
     */
    public function history(): View
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();
        $userId = (int) $currentUser->id_user;

        $riwayatSesi = Jadwal::with(['pembuat', 'teman', 'kuisList'])
            ->where(function ($q) use ($userId) {
                $q->where('id_pembuat', $userId)
                    ->orWhere('id_teman', $userId);
            })
            ->where(function ($q) use ($userId) {
                $q->where('status_validasi', 'tervalidasi')
                    ->orWhereHas('kuisList', fn ($k) => $k->where('id_user', $userId));
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('waktu')
            ->get();

        $totalSesiTervalidasi = $riwayatSesi->where('status_validasi', 'tervalidasi')->count();
        $kuisSelesaiList = $riwayatSesi
            ->map(function ($s) use ($userId) {
                /** @var Jadwal $s */
                return $s->kuisForUser($userId);
            })
            ->filter(fn ($k) => $k && $k->status_pengerjaan === 'selesai');

        $totalKuisSelesai = $kuisSelesaiList->count();
        $rataRataSkor = $totalKuisSelesai > 0
            ? (int) round($kuisSelesaiList->avg('skor'))
            : 0;
        $totalStreak = (int) $currentUser->streak;

        return view('history', compact(
            'riwayatSesi',
            'totalSesiTervalidasi',
            'totalKuisSelesai',
            'rataRataSkor',
            'totalStreak'
        ));
    }
}
