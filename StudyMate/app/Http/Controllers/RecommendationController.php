<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\Kuis;
use App\Models\User;
use App\Services\RecommendationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RecommendationController extends Controller
{
    protected RecommendationService $recommendationService;

    public function __construct(RecommendationService $recommendationService)
    {
        $this->recommendationService = $recommendationService;
    }

    /**
     * Tampilkan halaman Dashboard dengan Rekomendasi Teman Belajar (Usecase 5)
     */
    public function dashboard()
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        // Ambil rekomendasi berdasarkan Content-Based Filtering
        $recommendations = $this->recommendationService->getRecommendations($currentUser, 6);

        // Ambil ranking streak tertinggi (Top 5) beserta riwayat kuis yang selesai (SKPL Usecase 11)
        $topStreaks = User::with(['completedKuis' => function ($q) {
                $q->select(['id_kuis', 'id_user', 'id_jadwal', 'judul_kuis', 'skor', 'status_pengerjaan', 'tanggal_selesai']);
            }])
            ->where('streak', '>', 0)
            ->orderByDesc('streak')
            ->orderBy('id_user')
            ->take(5)
            ->get();

        // Hitung progres streak bulanan (Week 1 - Week 4) bulan berjalan untuk user login
        $now = Carbon::now();
        $weeklyStreak = [1 => false, 2 => false, 3 => false, 4 => false];

        $validatedDates = Jadwal::query()
            ->where(function ($q) use ($currentUser) {
                $q->where('id_pembuat', $currentUser->id_user)
                    ->orWhere('id_teman', $currentUser->id_user);
            })
            ->where('status_validasi', 'tervalidasi')
            ->whereYear('tanggal', $now->year)
            ->whereMonth('tanggal', $now->month)
            ->pluck('tanggal');

        foreach ($validatedDates as $tgl) {
            $day = Carbon::parse($tgl)->day;
            $weekNum = min(4, (int) ceil($day / 7));
            $weeklyStreak[$weekNum] = true;
        }

        $completedQuizDates = Kuis::query()
            ->where('id_user', $currentUser->id_user)
            ->where('status_pengerjaan', 'selesai')
            ->whereYear('tanggal_selesai', $now->year)
            ->whereMonth('tanggal_selesai', $now->month)
            ->pluck('tanggal_selesai');

        foreach ($completedQuizDates as $tgl) {
            if ($tgl) {
                $day = Carbon::parse($tgl)->day;
                $weekNum = min(4, (int) ceil($day / 7));
                $weeklyStreak[$weekNum] = true;
            }
        }

        $weeksCompleted = count(array_filter($weeklyStreak));

        return view('dashboard', compact(
            'currentUser',
            'recommendations',
            'topStreaks',
            'weeklyStreak',
            'weeksCompleted'
        ));
    }

    /**
     * Tampilkan halaman Cari Teman Belajar dengan Form Pencarian (FR-04)
     */
    public function index()
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        $recommendations = $this->recommendationService->getRecommendations(
            $currentUser,
            User::count()
        )->take(6);

        $filterOptions = $this->getFilterOptions();

        return view('cari', compact('recommendations', 'filterOptions'));
    }

    /**
     * Tampilkan halaman Semua Rekomendasi Teman Belajar (tanpa form pencarian)
     */
    public function allRecommendations()
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        $recommendations = $this->recommendationService->getRecommendations(
            $currentUser,
            User::count()
        );

        $hideFilters = true;
        return view('cari', compact('recommendations', 'hideFilters'));
    }

    /**
     * Opsi filter diambil dari profil user yang tersimpan agar selalu cocok
     * dengan data produksi/seeder.
     */
    private function getFilterOptions(): array
    {
        // Wilayah berasal dari API yang sama dengan form registrasi.
        // Prodi dan minat tetap diambil dari profil yang sudah tersimpan.
        $users = User::query()
            ->select(['prodi', 'bidang_diminati'])
            ->get();

        $prodis = $users->pluck('prodi')
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $interests = $users->flatMap(function ($user) {
                /** @var User $user */
                return $user->minat_list;
            })
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        return compact('prodis', 'interests');
    }

    /**
     * Proses Pencarian Teman Belajar berdasarkan kriteria (FR-04 / Usecase 4)
     */
    public function search(Request $request)
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        $nama     = trim((string) $request->query('nama', ''));
        $provinsi = trim((string) $request->query('provinsi', ''));
        $kota     = trim((string) $request->query('kota', ''));
        $gender   = trim((string) $request->query('gender', ''));
        $prodi    = trim((string) $request->query('prodi', ''));
        $bidang   = trim((string) $request->query('bidang', ''));

        $filters = array_filter([
            'nama'     => $nama,
            'provinsi' => $provinsi,
            'kota'     => $kota,
            'gender'   => $gender,
            'prodi'    => $prodi,
            'bidang'   => $bidang,
        ], fn ($val) => $val !== '');

        // Alternative flow: pencarian tanpa kriteria apapun -> tolak dengan pesan "Data tidak boleh kosong"
        if (empty($filters)) {
            $emptyMessage = 'Data tidak boleh kosong. Pilih minimal satu kriteria pencarian.';
            if ($request->has('submitted') || count($request->query()) > 0) {
                return redirect()->route('cari')->withErrors([
                    'search' => $emptyMessage,
                ]);
            }

            return view('hasil', [
                'results'            => collect(),
                'filters'            => [],
                'emptyCriteriaError' => $emptyMessage,
            ]);
        }

        // Query candidates exclude user login
        $query = User::where('id_user', '!=', $currentUser->id_user);
        $driver = $query->getConnection()->getDriverName();

        if ($nama !== '') {
            $query->whereRaw('LOWER(nama) LIKE ?', ['%' . mb_strtolower($nama) . '%']);
        }

        if ($gender !== '') {
            $query->whereRaw('LOWER(gender) = ?', [mb_strtolower($gender)]);
        }

        if ($prodi !== '') {
            $query->whereRaw('LOWER(prodi) LIKE ?', ['%' . mb_strtolower($prodi) . '%']);
        }

        if ($provinsi !== '') {
            $provExpr = $driver === 'sqlite'
                ? "LOWER(json_extract(lokasi, '$.provinsi'))"
                : "LOWER(JSON_UNQUOTE(JSON_EXTRACT(lokasi, '$.provinsi')))";
            $query->whereRaw("{$provExpr} = ?", [mb_strtolower($provinsi)]);
        }

        if ($kota !== '') {
            $kotaExpr = $driver === 'sqlite'
                ? "LOWER(json_extract(lokasi, '$.kota'))"
                : "LOWER(JSON_UNQUOTE(JSON_EXTRACT(lokasi, '$.kota')))";
            $query->whereRaw("{$kotaExpr} = ?", [mb_strtolower($kota)]);
        }

        if ($bidang !== '') {
            $query->where(function ($q) use ($bidang) {
                $q->whereJsonContains('bidang_diminati->predefined', $bidang)
                  ->orWhere('bidang_diminati->custom', $bidang)
                  ->orWhereRaw('LOWER(CAST(bidang_diminati AS CHAR)) LIKE ?', ['%' . mb_strtolower($bidang) . '%']);
            });
        }

        $results = $query->get()->map(function ($candidate) use ($currentUser) {
            /** @var User $candidate */
            $score = $this->recommendationService->calculateSimilarity($currentUser, $candidate);
            $candidate->similarity_score = round($score * 100);
            return $candidate;
        })->sortByDesc('similarity_score')->values();

        return view('hasil', compact('results', 'filters'));
    }
}
