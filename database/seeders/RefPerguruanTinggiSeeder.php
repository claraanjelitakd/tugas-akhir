<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder master Perguruan Tinggi Indonesia dari berkas CSV PDDikti.
 */
class RefPerguruanTinggiSeeder extends Seeder
{
    /**
     * Memuat daftar perguruan tinggi dari database/data/perguruan_tinggi_indonesia.csv.
     */
    public function run(): void
    {
        $path = database_path('data/perguruan_tinggi_indonesia.csv');
        if (! file_exists($path)) {
            $this->command?->warn("Berkas {$path} tidak ditemukan, melewati RefPerguruanTinggiSeeder.");

            return;
        }

        $handle = fopen($path, 'r');
        if (! $handle) {
            return;
        }

        // Lewati header
        fgetcsv($handle, 0, ';');

        $now = now();
        $seenNames = [];
        $batch = [];

        // Muat daftar provinsi & kabupaten aktif agar pemetaan wilayah aman terhadap FK
        $validProvinsis = DB::table('propinsi')->pluck('kode_provinsi')->flip()->all();
        $kabByProv = [];
        foreach (DB::table('kabupaten')->get(['kode_kabupaten', 'kode_provinsi', 'nama_kabupaten']) as $kab) {
            $kabByProv[$kab->kode_provinsi][] = $kab;
        }

        while (($row = fgetcsv($handle, 0, ';')) !== false) {
            $kodePt = trim((string) ($row[1] ?? ''));
            $statusPt = trim((string) ($row[2] ?? ''));
            $namaPt = preg_replace('/\s+/', ' ', trim((string) ($row[3] ?? ''))) ?? '';
            $kodePos = trim((string) ($row[7] ?? ''));

            if ($namaPt === '' || isset($seenNames[mb_strtolower($namaPt)])) {
                continue;
            }

            $kodeProvinsi = $this->resolveProvinsiFromPostalCode($kodePos);
            if ($kodeProvinsi !== null && ! isset($validProvinsis[$kodeProvinsi])) {
                $kodeProvinsi = null;
            }

            $kodeKabupaten = $kodeProvinsi !== null
                ? ($this->resolveKabupatenFromName($namaPt, $kabByProv[$kodeProvinsi] ?? [])
                    ?? $this->resolveKabupatenFromPostalCode($kodePos, $kodeProvinsi, $kabByProv[$kodeProvinsi] ?? []))
                : null;

            $seenNames[mb_strtolower($namaPt)] = true;
            $batch[] = [
                'kode_pt' => $kodePt !== '' ? $kodePt : null,
                'nama_pt' => mb_substr($namaPt, 0, 255),
                'singkatan' => null,
                'status_pt' => $statusPt !== '' ? mb_substr($statusPt, 0, 50) : null,
                'kode_negara' => 'ID',
                'kode_provinsi' => $kodeProvinsi,
                'kode_kabupaten' => $kodeKabupaten,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($batch) >= 500) {
                DB::table('ref_perguruan_tinggi')->insertOrIgnore($batch);
                $batch = [];
            }
        }

        if ($batch !== []) {
            DB::table('ref_perguruan_tinggi')->insertOrIgnore($batch);
        }

        fclose($handle);
        $this->command?->info('RefPerguruanTinggiSeeder selesai: '.count($seenNames).' perguruan tinggi.');
    }

    /**
     * Memetakan 2-3 digit awal kode pos Indonesia ke kode provinsi Kemendagri.
     */
    private function resolveProvinsiFromPostalCode(string $kodePos): ?string
    {
        if (! preg_match('/^\d{5}$/', $kodePos)) {
            return null;
        }

        $p2 = (int) substr($kodePos, 0, 2);
        $p3 = (int) substr($kodePos, 0, 3);

        if ($p2 >= 10 && $p2 <= 14) {
            return '31'; // DKI Jakarta
        }
        if ($p2 === 15 || $p2 === 42) {
            return '36'; // Banten
        }
        if (($p2 >= 16 && $p2 <= 17) || ($p2 >= 40 && $p2 <= 46)) {
            return '32'; // Jawa Barat
        }
        if ($p2 >= 20 && $p2 <= 22) {
            return '12'; // Sumatera Utara
        }
        if ($p2 >= 23 && $p2 <= 24) {
            return '11'; // Aceh
        }
        if ($p2 >= 25 && $p2 <= 27) {
            return '13'; // Sumatera Barat
        }
        if ($p2 === 28) {
            return '14'; // Riau
        }
        if ($p2 === 29) {
            return '21'; // Kepulauan Riau
        }
        if ($p2 >= 30 && $p2 <= 32) {
            return '16'; // Sumatera Selatan
        }
        if ($p2 === 33) {
            return '19'; // Kepulauan Bangka Belitung
        }
        if ($p2 >= 34 && $p2 <= 35) {
            return '18'; // Lampung
        }
        if ($p2 >= 36 && $p2 <= 37) {
            return '15'; // Jambi
        }
        if ($p2 >= 38 && $p2 <= 39) {
            return '17'; // Bengkulu
        }
        if ($p2 === 55) {
            return '34'; // DI Yogyakarta
        }
        if ($p2 >= 50 && $p2 <= 59) {
            return '33'; // Jawa Tengah
        }
        if ($p2 >= 60 && $p2 <= 69) {
            return '35'; // Jawa Timur
        }
        if ($p2 >= 70 && $p2 <= 72) {
            return '63'; // Kalimantan Selatan
        }
        if ($p2 >= 73 && $p2 <= 74) {
            return '62'; // Kalimantan Tengah
        }
        if ($p2 === 77) {
            return '65'; // Kalimantan Utara
        }
        if ($p2 >= 75 && $p2 <= 76) {
            return '64'; // Kalimantan Timur
        }
        if ($p2 >= 78 && $p2 <= 79) {
            return '61'; // Kalimantan Barat
        }
        if ($p2 >= 80 && $p2 <= 82) {
            return '51'; // Bali
        }
        if ($p2 >= 83 && $p2 <= 84) {
            return '52'; // Nusa Tenggara Barat
        }
        if ($p2 >= 85 && $p2 <= 87) {
            return '53'; // Nusa Tenggara Timur
        }
        if ($p3 >= 913 && $p3 <= 915) {
            return '76'; // Sulawesi Barat
        }
        if ($p2 >= 90 && $p2 <= 92) {
            return '73'; // Sulawesi Selatan
        }
        if ($p2 === 93) {
            return '74'; // Sulawesi Tenggara
        }
        if ($p2 === 94) {
            return '72'; // Sulawesi Tengah
        }
        if ($p2 === 95) {
            return '71'; // Sulawesi Utara
        }
        if ($p2 === 96) {
            return '75'; // Gorontalo
        }
        if ($p3 >= 977 && $p3 <= 978) {
            return '82'; // Maluku Utara
        }
        if ($p2 === 97) {
            return '81'; // Maluku
        }
        if ($p2 === 98) {
            return '92'; // Papua Barat
        }
        if ($p2 === 99) {
            return '91'; // Papua
        }

        return null;
    }

    /**
     * Mencocokkan nama kabupaten/kota dari nama perguruan tinggi pada provinsi terkait.
     *
     * @param  array<int, object>  $kabupatens
     */
    private function resolveKabupatenFromName(string $namaPt, array $kabupatens): ?string
    {
        $namaLower = mb_strtolower($namaPt);

        foreach ($kabupatens as $kab) {
            $clean = trim(str_ireplace(['kota ', 'kabupaten ', 'kab. '], '', mb_strtolower((string) $kab->nama_kabupaten)));
            if ($clean !== '' && str_contains($namaLower, $clean)) {
                return (string) $kab->kode_kabupaten;
            }
        }

        return null;
    }

    /**
     * Memetakan awalan kode pos ke kode kabupaten/kota untuk wilayah utama Indonesia.
     *
     * @param  array<int, object>  $kabupatens
     */
    private function resolveKabupatenFromPostalCode(string $kodePos, string $kodeProvinsi, array $kabupatens): ?string
    {
        if (! preg_match('/^\d{5}$/', $kodePos)) {
            return null;
        }

        $p2 = (int) substr($kodePos, 0, 2);
        $p3 = (int) substr($kodePos, 0, 3);
        $p4 = (int) substr($kodePos, 0, 4);

        // Peta kode pos -> kode kabupaten Kemendagri
        $targetKab = match ($kodeProvinsi) {
            '34' => match (true) {
                $p4 === 5528 || $p3 === 555 => '34.04', // Sleman (UGM, UII, UPN, Atma Jaya, dll)
                $p3 === 551 || $p3 === 552 => '34.71', // Kota Yogyakarta
                $p3 === 557 => '34.02', // Bantul
                $p3 === 556 => '34.01', // Kulon Progo
                $p3 === 558 => '34.03', // Gunungkidul
                default => null,
            },
            '31' => match ($p2) {
                10 => '31.71', // Jakarta Pusat
                11 => '31.73', // Jakarta Barat
                12 => '31.74', // Jakarta Selatan
                13 => '31.75', // Jakarta Timur
                14 => '31.72', // Jakarta Utara
                default => null,
            },
            '32' => match (true) {
                $p3 >= 401 && $p3 <= 402 => '32.73', // Kota Bandung
                $p3 >= 403 && $p3 <= 404 => '32.04', // Kabupaten Bandung
                $p3 === 405 => '32.77', // Kota Cimahi
                $p3 === 164 => '32.76', // Kota Depok
                $p3 === 161 => '32.71', // Kota Bogor
                $p3 >= 171 && $p3 <= 174 => '32.75', // Kota Bekasi
                default => null,
            },
            '33' => match (true) {
                $p3 >= 501 && $p3 <= 502 => '33.74', // Kota Semarang
                $p3 === 571 => '33.72', // Kota Surakarta
                default => null,
            },
            '35' => match (true) {
                $p3 >= 601 && $p3 <= 602 => '35.78', // Kota Surabaya
                $p3 === 651 => '35.73', // Kota Malang
                default => null,
            },
            '12' => ($p3 >= 201 && $p3 <= 202) ? '12.71' : null, // Kota Medan
            '51' => ($p3 >= 801 && $p3 <= 802) ? '51.71' : null, // Kota Denpasar
            '73' => ($p3 >= 901 && $p3 <= 902) ? '73.71' : null, // Kota Makassar
            default => null,
        };

        if ($targetKab === null) {
            return null;
        }

        foreach ($kabupatens as $kab) {
            if ((string) $kab->kode_kabupaten === $targetKab) {
                return $targetKab;
            }
        }

        return null;
    }
}
