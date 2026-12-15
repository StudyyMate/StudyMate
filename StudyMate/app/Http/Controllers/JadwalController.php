<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\Jadwal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JadwalController extends Controller
{
    /**
     * Tampilkan halaman Jadwal Belajar.
     */
    public function index(): View
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();
        $userId = $currentUser->id_user;

        // 1. Ambil ID teman-teman yang pernah berinteraksi di chat
        $partnerIds = Chat::query()
            ->where('id_pengirim', $userId)
            ->orWhere('id_penerima', $userId)
            ->orderByDesc('waktu_kirim')
            ->get()
            ->map(function ($chat) use ($userId) {
                /** @var Chat $chat */
                return $chat->id_pengirim === $userId
                    ? $chat->id_penerima
                    : $chat->id_pengirim;
            })
            ->unique()
            ->values();

        // Ambil objek User dari teman-teman yang sudah pernah di-chat
        $chatPartners = User::query()
            ->whereIn('id_user', $partnerIds)
            ->get();

        // 2. Ambil seluruh jadwal milik saya (sebagai pembuat atau teman yang diundang)
        $jadwalSaya = Jadwal::with(['pembuat', 'teman', 'kuisList'])
            ->where(function ($query) use ($userId) {
                $query->where('id_pembuat', $userId)
                    ->orWhere('id_teman', $userId);
            })
            ->orderBy('tanggal', 'asc')
            ->orderBy('waktu', 'asc')
            ->get();

        // Undangan masuk yang belum direspon (penerima adalah saya)
        $undanganMasuk = $jadwalSaya
            ->where('id_teman', $userId)
            ->where('status_jadwal', 'pending')
            ->values();

        // Undangan keluar buatan saya yang masih menunggu konfirmasi teman
        $undanganTerkirim = $jadwalSaya
            ->where('id_pembuat', $userId)
            ->where('status_jadwal', 'pending')
            ->values();

        // Sesi belajar aktif / mendatang: card baru menghilang untuk user ini jika
        // foto dokumentasi bersama sudah tervalidasi DAN kuis milik user ini sendiri sudah selesai.
        $sesiMendatang = $jadwalSaya
            ->whereIn('status_jadwal', ['accepted', 'disetujui'])
            ->reject(function ($j) use ($userId) {
                /** @var Jadwal $j */
                $myKuis = $j->kuisForUser($userId);
                return $j->status_validasi === 'tervalidasi'
                    && $myKuis
                    && $myKuis->status_pengerjaan === 'selesai';
            })
            ->values();

        // Undangan yang ditolak (khusus buatan saya agar mendapat umpan balik jelas)
        $jadwalDitolak = $jadwalSaya
            ->where('id_pembuat', $userId)
            ->where('status_jadwal', 'rejected')
            ->values();

        // Pengingat H-1: semua sesi yang berlangsung besok, sudah disetujui,
        // pengingat jadwal aktif, dan izin notifikasi pengguna aktif
        $notifikasiAktif = (bool) $currentUser->notifikasi_aktif;
        $tomorrow = Carbon::now()->addDay()->toDateString();

        $jadwalBesokList = $notifikasiAktif
            ? $sesiMendatang->filter(function ($j) use ($tomorrow) {
                /** @var Jadwal $j */
                $tgl = $j->tanggal instanceof Carbon
                    ? $j->tanggal->toDateString()
                    : substr((string) $j->tanggal, 0, 10);

                return $tgl === $tomorrow && (bool) $j->pengingat_aktif;
            })->values()
            : collect();

        $jadwalBesok = $jadwalBesokList->first();

        // Data event untuk widget kalender (#kalender)
        $calendarEvents = $jadwalSaya
            ->whereIn('status_jadwal', ['pending', 'accepted', 'disetujui'])
            ->map(function ($j) use ($userId) {
                /** @var Jadwal $j */
                $isPembuat = $j->id_pembuat === $userId;
                $partner = $isPembuat ? $j->teman : $j->pembuat;
                $dateStr = $j->tanggal instanceof Carbon
                    ? $j->tanggal->toDateString()
                    : substr((string) $j->tanggal, 0, 10);

                return [
                    'id'      => $j->id_jadwal,
                    'date'    => $dateStr,
                    'title'   => $j->nama_jadwal,
                    'time'    => Carbon::parse($j->waktu)->format('H.i') . ' WIB',
                    'partner' => $partner?->nama ?? 'Teman Belajar',
                    'status'  => in_array($j->status_jadwal, ['accepted', 'disetujui'], true) ? 'accepted' : 'pending',
                ];
            })
            ->values();

        return view('jadwal', compact(
            'chatPartners',
            'jadwalSaya',
            'undanganMasuk',
            'undanganTerkirim',
            'sesiMendatang',
            'jadwalDitolak',
            'jadwalBesok',
            'jadwalBesokList',
            'notifikasiAktif',
            'calendarEvents'
        ));
    }

    /**
     * Endpoint API AJAX untuk pencarian teman berdasarkan nama atau #id.
     */
    public function searchTeman(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $q = trim((string) $request->query('q', ''));

        if ($q === '') {
            return response()->json([]);
        }

        $query = User::query()->where('id_user', '!=', $userId);

        // Jika diawali dengan #, cari berdasarkan ID
        if (str_starts_with($q, '#')) {
            $idSearch = ltrim($q, '#');
            if (is_numeric($idSearch)) {
                $query->where('id_user', (int) $idSearch);
            } else {
                return response()->json([]);
            }
        } else {
            // Cari berdasarkan nama
            $query->where('nama', 'LIKE', "%{$q}%");
        }

        $users = $query->limit(10)->get(['id_user', 'nama', 'foto_profil', 'prodi']);

        return response()->json($users);
    }

    /**
     * Simpan jadwal baru (FR-06) + kirim notifikasi undangan (FR-07).
     */
    public function store(Request $request): RedirectResponse
    {
        $userId = Auth::id();

        $validated = $request->validate([
            'id_teman'  => ['required', 'integer', 'exists:users,id_user', Rule::notIn([$userId])],
            'topik'     => ['required', 'string', 'max:100'],
            'tanggal'   => ['required', 'date', 'after_or_equal:today'],
            'hari'      => ['nullable', 'string', 'max:20'],
            'waktu'     => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'pengingat' => ['nullable', 'boolean'],
        ], [
            'id_teman.required'      => 'Lengkapi data penjadwalan: pilih teman belajar terlebih dahulu.',
            'id_teman.exists'        => 'Teman belajar tidak ditemukan.',
            'id_teman.not_in'        => 'Anda tidak dapat mengundang diri sendiri ke sesi belajar.',
            'topik.required'         => 'Lengkapi data penjadwalan: topik belajar tidak boleh kosong.',
            'topik.max'              => 'Topik belajar maksimal 100 karakter.',
            'tanggal.required'       => 'Lengkapi data penjadwalan: tanggal tidak boleh kosong.',
            'tanggal.date'           => 'Format tanggal tidak valid.',
            'tanggal.after_or_equal' => 'Tanggal sesi belajar tidak boleh di masa lalu.',
            'waktu.required'         => 'Lengkapi data penjadwalan: waktu belajar tidak boleh kosong.',
            'waktu.regex'            => 'Format waktu belajar tidak valid.',
        ]);

        // Parsing tanggal
        $carbonDate = Carbon::parse($validated['tanggal']);
        $parsedDate = $carbonDate->format('Y-m-d');

        // Hari otomatis disinkronkan dari tanggal
        $namaHariMap = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];
        $hariOtomatis = $namaHariMap[$carbonDate->dayOfWeek] ?? ($validated['hari'] ?? 'Senin');

        // Parsing waktu ke format TIME MySQL (HH:mm:ss)
        $parsedTime = Carbon::parse($validated['waktu'])->format('H:i:s');
        $temanId = (int) $validated['id_teman'];

        // Validasi waktu tidak boleh sudah terlewat jika jadwal dibuat untuk hari ini
        $scheduledDateTime = Carbon::parse("{$parsedDate} {$parsedTime}");
        if ($scheduledDateTime->isPast()) {
            return back()->withInput()->withErrors([
                'waktu' => 'Waktu sesi belajar sudah terlewat. Pilih waktu yang akan datang.',
            ]);
        }

        // Validasi konflik jadwal (bentrok) untuk pembuat jadwal
        $conflictPembuat = Jadwal::query()
            ->whereDate('tanggal', $parsedDate)
            ->where('waktu', $parsedTime)
            ->whereIn('status_jadwal', ['pending', 'accepted', 'disetujui'])
            ->where(function ($q) use ($userId) {
                $q->where('id_pembuat', $userId)
                    ->orWhere('id_teman', $userId);
            })
            ->exists();

        if ($conflictPembuat) {
            return back()->withInput()->withErrors([
                'waktu' => 'Jadwal bentrok! Anda sudah memiliki sesi belajar pada tanggal dan waktu tersebut.',
            ]);
        }

        // Validasi konflik jadwal (bentrok) untuk teman yang diundang
        $conflictTeman = Jadwal::query()
            ->whereDate('tanggal', $parsedDate)
            ->where('waktu', $parsedTime)
            ->whereIn('status_jadwal', ['pending', 'accepted', 'disetujui'])
            ->where(function ($q) use ($temanId) {
                $q->where('id_pembuat', $temanId)
                    ->orWhere('id_teman', $temanId);
            })
            ->exists();

        if ($conflictTeman) {
            return back()->withInput()->withErrors([
                'waktu' => 'Jadwal bentrok! Teman belajar yang dipilih sudah memiliki sesi pada tanggal dan waktu tersebut.',
            ]);
        }

        Jadwal::create([
            'id_pembuat'      => $userId,
            'id_teman'        => $temanId,
            'nama_jadwal'     => trim($validated['topik']),
            'tanggal'         => $parsedDate,
            'hari'            => $hariOtomatis,
            'waktu'           => $parsedTime,
            'pengingat_aktif' => $request->boolean('pengingat'),
            'status_jadwal'   => 'pending',
            'status_validasi' => 'belum',
        ]);

        return redirect()->route('jadwal')->with('success', 'Jadwal sesi belajar berhasil dibuat dan undangan telah dikirim!');
    }

    /**
     * Respon undangan sesi belajar (Setuju / Tolak).
     */
    public function respond(Request $request, Jadwal $jadwal): JsonResponse|RedirectResponse
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();
        $userId = $currentUser->id_user;

        // Hanya penerima undangan yang berhak merespons
        if ($jadwal->id_teman !== $userId) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $validated = $request->validate([
            'action' => ['required', 'string', 'in:Setuju,Tolak'],
        ]);

        $action = $validated['action'];

        if ($action === 'Setuju') {
            $parsedDate = $jadwal->tanggal instanceof Carbon
                ? $jadwal->tanggal->toDateString()
                : substr((string) $jadwal->tanggal, 0, 10);

            // Cek bentrok dengan jadwal lain yang sudah disetujui
            $hasAcceptedConflict = Jadwal::query()
                ->where('id_jadwal', '!=', $jadwal->id_jadwal)
                ->whereDate('tanggal', $parsedDate)
                ->where('waktu', $jadwal->waktu)
                ->whereIn('status_jadwal', ['accepted', 'disetujui'])
                ->where(function ($q) use ($userId, $jadwal) {
                    $q->where('id_pembuat', $userId)
                        ->orWhere('id_teman', $userId)
                        ->orWhere('id_pembuat', $jadwal->id_pembuat)
                        ->orWhere('id_teman', $jadwal->id_pembuat);
                })
                ->exists();

            if ($hasAcceptedConflict) {
                $conflictMsg = 'Jadwal bentrok dengan sesi belajar lain yang sudah disetujui.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $conflictMsg], 422);
                }

                return redirect()->route('jadwal')->withErrors(['jadwal' => $conflictMsg]);
            }

            $jadwal->update(['status_jadwal' => 'accepted']);
            $message = 'Undangan diterima';
        } else {
            $jadwal->update(['status_jadwal' => 'rejected']);
            $message = 'Undangan ditolak';
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'status'  => $jadwal->status_jadwal,
                'message' => $message,
            ]);
        }

        return redirect()->route('jadwal')->with('success', $message);
    }
}
