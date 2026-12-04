<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
}
