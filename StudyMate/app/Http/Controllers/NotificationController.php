<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Ambil daftar notifikasi langsung dari tabel jadwals (tanpa tabel notifications):
     * 1. Undangan sesi belajar masuk (status_jadwal = pending)
     * 2. Pengingat jadwal H-1 (sesi besok yang sudah disetujui & pengingat_aktif = true)
     *
     * @return array{enabled: bool, count: int, notifications: array<int, array<string, mixed>>}
     */
    public static function getNotificationsForUser(User $user): array
    {
        $enabled = (bool) $user->notifikasi_aktif;

        if (!$enabled) {
            return [
                'enabled'       => false,
                'count'         => 0,
                'notifications' => [],
            ];
        }

        $userId = $user->id_user;
        $tomorrow = Carbon::now()->addDay()->toDateString();
        $items = [];

        // 1. Undangan masuk yang belum direspon (FR-07)
        $undanganList = Jadwal::with('pembuat')
            ->where('id_teman', $userId)
            ->where('status_jadwal', 'pending')
            ->orderBy('tanggal', 'asc')
            ->orderBy('waktu', 'asc')
            ->get();

        foreach ($undanganList as $jadwal) {
            $pembuatNama = $jadwal->pembuat?->nama ?? 'Teman Belajar';
            $tanggalFmt = Carbon::parse($jadwal->tanggal)->locale('id')->translatedFormat('d F Y');
            $waktuFmt = Carbon::parse($jadwal->waktu)->format('H.i');

            $items[] = [
                'id'      => 'undangan-' . $jadwal->id_jadwal,
                'type'    => 'undangan',
                'title'   => 'Undangan Sesi Belajar',
                'message' => "{$pembuatNama} mengundangmu belajar \"{$jadwal->nama_jadwal}\" pada {$jadwal->hari}, {$tanggalFmt} pukul {$waktuFmt} WIB.",
                'meta'    => "{$jadwal->hari}, {$waktuFmt} WIB",
                'url'     => route('jadwal'),
            ];
        }

        // 2. Pengingat jadwal H-1 untuk kedua mahasiswa (FR-08)
        $reminderList = Jadwal::with(['pembuat', 'teman'])
            ->where(function ($query) use ($userId) {
                $query->where('id_pembuat', $userId)
                    ->orWhere('id_teman', $userId);
            })
            ->whereIn('status_jadwal', ['accepted', 'disetujui'])
            ->where('pengingat_aktif', true)
            ->whereDate('tanggal', $tomorrow)
            ->where(function ($q) use ($userId) {
                $q->where('status_validasi', '!=', 'tervalidasi')
                    ->orWhereDoesntHave('kuisList', fn ($k) => $k->where('id_user', $userId)->where('status_pengerjaan', 'selesai'));
            })
            ->orderBy('waktu', 'asc')
            ->get();

        foreach ($reminderList as $jadwal) {
            $partner = $jadwal->id_pembuat === $userId ? $jadwal->teman : $jadwal->pembuat;
            $partnerNama = $partner?->nama ?? 'Teman Belajar';
            $tanggalFmt = Carbon::parse($jadwal->tanggal)->locale('id')->translatedFormat('d F Y');
            $waktuFmt = Carbon::parse($jadwal->waktu)->format('H.i');

            $items[] = [
                'id'      => 'reminder-' . $jadwal->id_jadwal,
                'type'    => 'pengingat_h1',
                'title'   => 'Pengingat Sesi Belajar (H-1)',
                'message' => "Besok kamu ada sesi belajar \"{$jadwal->nama_jadwal}\" bersama {$partnerNama} pada {$jadwal->hari}, {$tanggalFmt} pukul {$waktuFmt} WIB.",
                'meta'    => $jadwal->reminder_sent_at
                    ? $jadwal->reminder_sent_at->diffForHumans()
                    : "Besok, {$waktuFmt} WIB",
                'url'     => route('jadwal'),
            ];
        }

        return [
            'enabled'       => true,
            'count'         => count($items),
            'notifications' => $items,
        ];
    }

    /**
     * Endpoint JSON untuk memuat notifikasi pada dropdown Topbar.
     */
    public function index(): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $payload = self::getNotificationsForUser($user);

        if (!$payload['enabled']) {
            $payload['message'] = 'Izin notifikasi dinonaktifkan. Aktifkan untuk menerima undangan dan pengingat H-1.';
        }

        return response()->json($payload);
    }

    /**
     * Ubah preferensi izin notifikasi pengguna (aktif / nonaktif).
     */
    public function togglePreference(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'notifikasi_aktif' => ['required', 'boolean'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $user->update([
            'notifikasi_aktif' => (bool) $validated['notifikasi_aktif'],
        ]);

        $payload = self::getNotificationsForUser($user->fresh());
        $message = $user->notifikasi_aktif
            ? 'Izin notifikasi diaktifkan.'
            : 'Izin notifikasi dinonaktifkan. Anda tidak akan menerima notifikasi undangan maupun pengingat H-1.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(array_merge($payload, [
                'success'          => true,
                'notifikasi_aktif' => (bool) $user->notifikasi_aktif,
                'message'          => $message,
            ]));
        }

        return back()->with('success', $message);
    }
}
