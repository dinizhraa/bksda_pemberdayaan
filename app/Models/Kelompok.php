<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Kelompok extends Model
{
    /**
     * @var array<string, string>
     */
    public const GROUP_LIST_COLUMNS = [
        'No' => 'no',
        'Tahun Pembentukan' => 'tahun_pembentukan',
        'Nama Kelompok' => 'nama_kelompok',
        'Desa' => 'desa.nama_desa',
        'Kecamatan' => 'kecamatan',
        'Kabupaten' => 'kabupaten',
        'Jenis Usaha' => 'jenis_usaha',
        'SK Kelompok' => 'sk_kelompok',
        'Jumlah Anggota Laki-laki' => 'jumlah_anggota_laki_laki',
        'Jumlah Anggota Perempuan' => 'jumlah_anggota_perempuan',
    ];

    /**
     * @var array<string, string>
     */
    public const TABLE_COLUMNS = [
        'No' => 'no',
        'Tahun Pembentukan' => 'tahun_pembentukan',
        'Nama Kelompok' => 'nama_kelompok',
        'Desa' => 'desa.nama_desa',
        'Kecamatan' => 'kecamatan',
        'Kabupaten' => 'kabupaten',
        'Jenis Usaha' => 'jenis_usaha',
        'SK Kelompok' => 'sk_kelompok',
        'Jumlah Anggota Laki-laki' => 'jumlah_anggota_laki_laki',
        'Jumlah Anggota Perempuan' => 'jumlah_anggota_perempuan',
        'Tahun Pembinaan' => 'tahun_pembinaan',
        'Tahun Monitoring' => 'tahun_monitoring',
        'Status Kelompok' => 'status_kelompok',
        'Kawasan' => 'kawasan.nama_kawasan',
        'Nama Ketua' => 'nama_ketua',
        'No HP' => 'no_hp',
        'Latitude' => 'latitude',
        'Longitude' => 'longitude',
        'Total Anggota' => 'jumlah_anggota',
        'Jumlah Bantuan (Rp)' => 'jumlah_bantuan',
        'Catatan Kebutuhan / Hasil Monev' => 'catatan_kebutuhan_hasil_monev',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tahun_pembinaan' => 'integer',
            'tahun_pembentukan' => 'integer',
            'tahun_monitoring' => 'integer',
        ];
    }

    public function kawasan()
    {
        return $this->belongsTo(Kawasan::class);
    }

    public function desa()
    {
        return $this->belongsTo(Desa::class);
    }

    public function aiEvaluation(): HasOne
    {
        return $this->hasOne(AiGroupEvaluation::class);
    }

    public function kegiatanKelompoks(): HasMany
    {
        return $this->hasMany(KegiatanKelompok::class)
            ->orderByDesc('tanggal_kegiatan')
            ->orderByDesc('id');
    }

    public function nteKelompokBulanans(): HasMany
    {
        return $this->hasMany(NteKelompokBulanan::class)
            ->orderByDesc('tahun')
            ->orderByDesc('bulan');
    }

    public function latestActivityYear(string $jenisKegiatan): ?int
    {
        $activity = $this->kegiatanKelompoks->firstWhere('jenis_kegiatan', $jenisKegiatan);

        return $activity?->tanggal_kegiatan?->year;
    }
}
