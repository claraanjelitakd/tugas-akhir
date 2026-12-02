<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model RefPerguruanTinggi (tabel: ref_perguruan_tinggi).
 *
 * Menyimpan daftar master perguruan tinggi beserta relasi wilayahnya
 * untuk pilihan studi lanjut (F18B) dan auto-mapping lokasi studi (F5A0-F5A2).
 */
class RefPerguruanTinggi extends Model
{
    use HasFactory;

    protected $table = 'ref_perguruan_tinggi';

    protected $fillable = [
        'kode_pt',
        'nama_pt',
        'singkatan',
        'status_pt',
        'kode_negara',
        'kode_provinsi',
        'kode_kabupaten',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Relasi ke negara lokasi perguruan tinggi.
     */
    public function negara(): BelongsTo
    {
        return $this->belongsTo(RefNegara::class, 'kode_negara', 'kode_negara');
    }

    /**
     * Relasi ke provinsi lokasi perguruan tinggi.
     */
    public function provinsi(): BelongsTo
    {
        return $this->belongsTo(Propinsi::class, 'kode_provinsi', 'kode_provinsi');
    }

    /**
     * Relasi ke kabupaten/kota lokasi perguruan tinggi.
     */
    public function kabupaten(): BelongsTo
    {
        return $this->belongsTo(Kabupaten::class, 'kode_kabupaten', 'kode_kabupaten');
    }
}
