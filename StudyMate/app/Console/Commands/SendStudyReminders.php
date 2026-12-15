<?php

namespace App\Console\Commands;

use App\Models\Jadwal;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendStudyReminders extends Command
{
    protected $signature = 'study:send-reminders';
    protected $description = 'Proses pengingat H-1 untuk jadwal sesi belajar yang sudah disetujui dan akan berlangsung besok';

    public function handle(): int
    {
        $tomorrow = Carbon::now()->addDay()->toDateString();

        // Cari jadwal besok yang sudah disetujui, pengingat aktif, dan belum pernah diproses
        $jadwals = Jadwal::with(['pembuat', 'teman', 'kuisList'])
            ->whereDate('tanggal', $tomorrow)
            ->whereIn('status_jadwal', ['accepted', 'disetujui'])
            ->where('pengingat_aktif', true)
            ->whereNull('reminder_sent_at')
            ->get()
            ->reject(function ($j) {
                /** @var Jadwal $j */
                if ($j->status_validasi !== 'tervalidasi') {
                    return false;
                }
                $pembuatDone = $j->kuisForUser($j->id_pembuat)?->status_pengerjaan === 'selesai';
                $temanDone   = $j->kuisForUser($j->id_teman)?->status_pengerjaan === 'selesai';
                return $pembuatDone && $temanDone;
            });

        $notifiedUsers = 0;

        foreach ($jadwals as $jadwal) {
            /** @var Jadwal $jadwal */
            $pembuat = $jadwal->pembuat;
            $teman   = $jadwal->teman;
            $tglStr  = $jadwal->tanggal ? Carbon::parse($jadwal->tanggal)->format('Y-m-d') : $tomorrow;

            if ($pembuat) {
                if ($pembuat->notifikasi_aktif) {
                    $notifiedUsers++;
                    Log::info("Pengingat H-1 Jadwal Belajar ke Pembuat: {$pembuat->nama} ({$pembuat->email}) untuk jadwal '{$jadwal->nama_jadwal}' pada tanggal {$tglStr} jam {$jadwal->waktu}");
                } else {
                    Log::info("Pengingat H-1 dilewati untuk Pembuat {$pembuat->nama} ({$pembuat->email}): izin notifikasi nonaktif.");
                }
            }

            if ($teman) {
                if ($teman->notifikasi_aktif) {
                    $notifiedUsers++;
                    Log::info("Pengingat H-1 Jadwal Belajar ke Teman: {$teman->nama} ({$teman->email}) untuk jadwal '{$jadwal->nama_jadwal}' pada tanggal {$tglStr} jam {$jadwal->waktu}");
                } else {
                    Log::info("Pengingat H-1 dilewati untuk Teman {$teman->nama} ({$teman->email}): izin notifikasi nonaktif.");
                }
            }

            // Tandai jadwal sudah diproses agar tidak terjadi duplikasi pengiriman
            $jadwal->update(['reminder_sent_at' => now()]);
        }

        $this->info("Pengingat H-1 berhasil diproses untuk {$jadwals->count()} jadwal ({$notifiedUsers} penerima aktif).");

        return self::SUCCESS;
    }
}
