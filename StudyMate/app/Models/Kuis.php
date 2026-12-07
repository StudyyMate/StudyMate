<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kuis extends Model
{
    use HasFactory;

    protected $table = 'kuis';
    protected $primaryKey = 'id_kuis';
    public $timestamps = false;

    protected $fillable = [
        'id_user',
        'id_jadwal',
        'judul_kuis',
        'data_soal',
        'jawaban_pengguna',
        'skor',
        'status_pengerjaan',
        'tanggal_selesai',
    ];

    protected $casts = [
        'data_soal'        => 'array',
        'jawaban_pengguna' => 'array',
        'skor'             => 'integer',
        'tanggal_selesai'  => 'datetime',
    ];

    /**
     * Hitung bonus poin streak berdasarkan skor kuis (0-100).
     * Upload foto dokumentasi memberi +1 streak; tambahan streak ditentukan dari nilai kuis:
     * - Setiap 10 poin skor (1 jawaban benar dari 10 soal) = +1 streak
     * - Contoh: skor 50 -> +5 streak (total 1 + 5 = 6), skor 100 -> +10 streak (total 1 + 10 = 11)
     */
    public static function calculateStreakBonus(int $skor): int
    {
        return max(0, (int) round($skor / 10));
    }

    public function getBonusStreakAttribute(): int
    {
        if ($this->status_pengerjaan !== 'selesai' || $this->skor === null) {
            return 0;
        }

        return self::calculateStreakBonus((int) $this->skor);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function jadwal()
    {
        return $this->belongsTo(Jadwal::class, 'id_jadwal', 'id_jadwal');
    }
}
