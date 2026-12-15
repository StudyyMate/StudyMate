<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id_jadwal
 * @property int $id_pembuat
 * @property int $id_teman
 * @property string $nama_jadwal
 * @property Carbon|null $tanggal
 * @property string $hari
 * @property string $waktu
 * @property bool $pengingat_aktif
 * @property string $status_jadwal
 * @property string|null $foto_realtime
 * @property string $status_validasi
 * @property Carbon|null $reminder_sent_at
 * @property-read User|null $pembuat
 * @property-read User|null $teman
 */
class Jadwal extends Model
{
    use HasFactory;

    protected $table = 'jadwals';
    protected $primaryKey = 'id_jadwal';
    public $timestamps = false;

    protected $fillable = [
        'id_pembuat',
        'id_teman',
        'nama_jadwal',
        'tanggal',
        'hari',
        'waktu',
        'pengingat_aktif',
        'status_jadwal',
        'foto_realtime',
        'status_validasi',
        'reminder_sent_at',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'pengingat_aktif' => 'boolean',
        'reminder_sent_at' => 'datetime',
    ];

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'id_pembuat', 'id_user');
    }

    public function teman()
    {
        return $this->belongsTo(User::class, 'id_teman', 'id_user');
    }

    public function kuisList()
    {
        return $this->hasMany(Kuis::class, 'id_jadwal', 'id_jadwal');
    }

    /**
     * Ambil data kuis milik user tertentu untuk jadwal ini.
     */
    public function kuisForUser(?int $userId): ?Kuis
    {
        if (!$userId) {
            return null;
        }

        if ($this->relationLoaded('kuisList')) {
            return $this->kuisList->firstWhere('id_user', $userId);
        }

        return $this->kuisList()->where('id_user', $userId)->first();
    }
}
