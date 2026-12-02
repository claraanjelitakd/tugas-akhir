<?php

namespace App\Services\Kuesioner;

/**
 * Registri terpusat untuk kode pertanyaan kanonik (baku) pada aplikasi Tracer Study UKDW.
 *
 * Kode kanonik adalah kode pertanyaan standar Dikti, kode profil alumni (`BIO_*`), dan
 * kode evaluasi pengguna lulusan (`EVA_*`) yang terhubung langsung ke perhitungan kelengkapan,
 * database view, grafik analitik, serta integrasi profil. Karena itu, kode pertanyaan kanonik
 * dilindungi agar tidak dapat diubah kodenya atau dihapus oleh administrator.
 */
class CanonicalQuestionRegistry
{
    /**
     * Daftar kode pertanyaan profil alumni yang dikelola pada modul Profil (`/alumni/profil`)
     * beserta penjelasan arti masing-masing kode.
     *
     * @var array<string, string>
     */
    public const PROFILE_CODE_DESCRIPTIONS = [
        'F1' => 'Nomor Induk Mahasiswa (NIM)',
        'F2A' => 'Nama lengkap alumni',
        'F2B' => 'Nomor telepon / WhatsApp aktif alumni',
        'F2C' => 'Alamat email aktif alumni',
        'F2D' => 'Alamat tempat tinggal (domisili) alumni saat ini',
        'BIO_TANGGAL_LAHIR' => 'Tanggal lahir alumni (dari data akademik)',
        'BIO_JK' => 'Jenis kelamin alumni (dari data akademik)',
        'BIO_TGL_LULUS' => 'Tanggal kelulusan / yudisium alumni',
        'BIO_JUDUL_TA' => 'Judul tugas akhir / skripsi alumni',
        'BIO_WARGA_NEGARA' => 'Kewarganegaraan alumni (WNI / WNA)',
        'BIO_PROVINSI' => 'Provinsi domisili alumni',
        'BIO_KABUPATEN' => 'Kabupaten / kota domisili alumni',
        'BIO_KECAMATAN' => 'Kecamatan domisili alumni',
        'BIO_KELURAHAN' => 'Kelurahan / desa domisili alumni',
        'BIO_KODE_POS' => 'Kode pos domisili alumni',
        'BIO_LINKEDIN_URL' => 'Tautan (URL) profil LinkedIn alumni',
        'BIO_LINKEDIN_USER' => 'Username / handle akun LinkedIn alumni',
        'BIO_INSTAGRAM_URL' => 'Tautan profil Instagram alumni',
        'BIO_FACEBOOK_URL' => 'Tautan profil Facebook alumni',
        'BIO_SKILLS' => 'Daftar keahlian / kompetensi utama (skills) alumni',
        'BIO_EXPERIENCE' => 'Ringkasan riwayat pengalaman kerja (experience) alumni',
        'F2E' => 'Nama perusahaan / instansi tempat bekerja',
        'F2E1' => 'Nama atasan langsung di tempat bekerja',
        'F2E2' => 'Nomor telepon atasan di tempat bekerja',
        'F2E3' => 'Alamat email atasan di tempat bekerja',
        'F2F' => 'Alamat lengkap perusahaan / instansi tempat bekerja',
        'F2G' => 'Posisi / jabatan alumni di tempat bekerja',
        'F2H' => 'Skala perusahaan / instansi (Lokal, Nasional, Multinasional)',
        'F5A0' => 'Negara lokasi tempat bekerja / wiraswasta / studi lanjut',
        'F5A1' => 'Provinsi tempat alumni bekerja',
        'F5A2' => 'Kabupaten / kota tempat alumni bekerja',
        'F510' => 'Lokasi tempat alumni bekerja (dalam / luar negeri)',
        'F5B' => 'Nama perusahaan / kantor tempat alumni bekerja (versi survei Dikti)',
        'F5C' => 'Posisi / jabatan bila alumni berwiraswasta',
        'F5D' => 'Tingkat tempat kerja alumni (Lokal / Nasional / Multinasional)',
        'F5E' => 'Status izin / pendaftaran usaha wiraswasta',
        'F1101' => 'Jenis perusahaan / instansi / institusi tempat bekerja',
        'F505' => 'Rata-rata pendapatan / gaji per bulan (take home pay)',
        'BIO_BIDANG_DIVISI' => 'Bidang pekerjaan / divisi / sektor industri',
        'BIO_INST_BENTUK' => 'Bentuk lembaga / perusahaan tempat bekerja',
        'BIO_INST_LOKASI' => 'Wilayah penempatan kerja',
        'BIO_INST_KODEPOS' => 'Kode pos kantor / lokasi usaha',
        'BIO_PEND_TINGKAT' => 'Jenjang pendidikan studi lanjut (S2, S3, Profesi)',
        'BIO_PEND_KAMPUS' => 'Nama perguruan tinggi studi lanjut',
        'BIO_PEND_PRODI' => 'Program studi pada jenjang studi lanjut',
    ];

    /**
     * Daftar kode pertanyaan kuesioner standar Dikti yang menjadi sumber data grafik analitik
     * dan indikator IKU pada `TracerAnalyticsService`, beserta penjelasan artinya.
     *
     * @var array<string, string>
     */
    public const ANALYTICS_CODE_DESCRIPTIONS = [
        'F301' => 'Waktu mulai mencari pekerjaan (sebelum/sesudah lulus dan jumlah bulan)',
        'F4' => 'Cara / saluran yang digunakan alumni untuk mencari pekerjaan',
        'F6' => 'Jumlah perusahaan / instansi yang dilamar alumni',
        'F7' => 'Jumlah perusahaan / instansi yang merespons lamaran alumni',
        'F7A' => 'Jumlah perusahaan / instansi yang mengundang wawancara kerja',
        'F8' => 'Status / kategori pekerjaan alumni saat ini (Bekerja, Wiraswasta, Studi Lanjut, Mencari Kerja, dll.)',
        'F1001' => 'Keaktifan mencari pekerjaan dalam 4 minggu terakhir',
        'F1201' => 'Sumber dana pembiayaan kuliah (bukan ketika studi lanjut)',
        'F14' => 'Tingkat relevansi antara bidang studi dengan pekerjaan / studi lanjut saat ini',
        'F15' => 'Tingkat kesesuaian jenjang pendidikan untuk pekerjaan saat ini',
        'F16' => 'Alasan mengambil pekerjaan yang tidak relevan dengan bidang studi',
        'F502' => 'Masa tunggu mendapatkan pekerjaan pertama / memulai wirausaha (dalam bulan)',
        'F18A' => 'Sumber biaya studi lanjut (Biaya Sendiri / Beasiswa)',
        'F18B' => 'Perguruan tinggi studi lanjut',
        'F18C' => 'Program studi pada pendidikan lanjut',
        'F18D' => 'Tanggal mulai studi lanjut',
        'F21' => 'Penekanan metode pembelajaran: Perkuliahan',
        'F22' => 'Penekanan metode pembelajaran: Mendemonstrasikan',
        'F23' => 'Penekanan metode pembelajaran: Penelitian/partisipasi dalam proyek riset',
        'F24' => 'Penekanan metode pembelajaran: Magang/praktik kerja',
        'F25' => 'Penekanan metode pembelajaran: Praktikum',
        'F26' => 'Penekanan metode pembelajaran: Kerja lapangan',
        'F27' => 'Penekanan metode pembelajaran: Diskusi',
        'F28' => 'Penekanan metode pembelajaran: Responsi/tutorial',
        'F29' => 'Penekanan metode pembelajaran: Seminar',
        'F30' => 'Penekanan metode pembelajaran: Studio',
        'F31' => 'Penekanan metode pembelajaran: Perancangan',
        'F32' => 'Penekanan metode pembelajaran: Pengembangan (misal produk/karya seni)',
        'F33' => 'Penekanan metode pembelajaran: Tugas akhir',
        'F34' => 'Penekanan metode pembelajaran: Pelatihan bela negara',
        'F35' => 'Penekanan metode pembelajaran: Pertukaran pelajar',
        'F36' => 'Penekanan metode pembelajaran: Wirausaha',
        'F37' => 'Penekanan metode pembelajaran: Pengabdian kepada masyarakat',
        'F1761' => 'Kompetensi saat lulus: Etika',
        'F1762' => 'Kompetensi diperlukan dalam pekerjaan: Etika',
        'F1763' => 'Kompetensi saat lulus: Keahlian berdasarkan bidang ilmu',
        'F1764' => 'Kompetensi diperlukan dalam pekerjaan: Keahlian berdasarkan bidang ilmu',
        'F1765' => 'Kompetensi saat lulus: Bahasa Inggris',
        'F1766' => 'Kompetensi diperlukan dalam pekerjaan: Bahasa Inggris',
        'F1767' => 'Kompetensi saat lulus: Penggunaan teknologi informasi',
        'F1768' => 'Kompetensi diperlukan dalam pekerjaan: Penggunaan teknologi informasi',
        'F1769' => 'Kompetensi saat lulus: Komunikasi',
        'F1770' => 'Kompetensi diperlukan dalam pekerjaan: Komunikasi',
        'F1771' => 'Kompetensi saat lulus: Kerja sama tim',
        'F1772' => 'Kompetensi diperlukan dalam pekerjaan: Kerja sama tim',
        'F1773' => 'Kompetensi saat lulus: Pengembangan diri',
        'F1774' => 'Kompetensi diperlukan dalam pekerjaan: Pengembangan diri',
        'F1775' => 'Kompetensi saat lulus: Berpikir kritis',
        'F1776' => 'Kompetensi diperlukan dalam pekerjaan: Berpikir kritis',
        'F1777' => 'Kompetensi saat lulus: Kreativitas',
        'F1778' => 'Kompetensi diperlukan dalam pekerjaan: Kreativitas',
        'F1779' => 'Kompetensi saat lulus: Kewirausahaan',
        'F1780' => 'Kompetensi diperlukan dalam pekerjaan: Kewirausahaan',
        'F1781' => 'Kompetensi saat lulus: Adaptasi',
        'F1782' => 'Kompetensi diperlukan dalam pekerjaan: Adaptasi',
    ];

    /**
     * Daftar kode pertanyaan kanonik untuk kuesioner Evaluasi Pengguna Lulusan (Atasan)
     * yang terhubung ke master perusahaan dan analitik penilaian atasan.
     *
     * @var array<string, string>
     */
    public const EVALUATION_CODE_DESCRIPTIONS = [
        'EVA_TINGKAT_KESIAPAN_KERJA' => 'Penilaian atasan terhadap tingkat kesiapan alumni dalam bekerja',
        'EVA_INTEGRITAS' => 'Penilaian atasan terhadap integritas (etika dan moral) alumni',
        'EVA_KEAHLIAN_ILMU' => 'Penilaian atasan terhadap keahlian berdasarkan bidang ilmu',
        'EVA_KOMUNIKASI' => 'Penilaian atasan terhadap kemampuan komunikasi alumni',
        'EVA_KERJASAMA_TIM' => 'Penilaian atasan terhadap kemampuan kerja sama tim alumni',
        'EVA_PENGEMBANGAN_DIRI' => 'Penilaian atasan terhadap pengembangan diri alumni',
        'EVA_KREATIVITAS' => 'Penilaian atasan terhadap kreativitas alumni',
        'EVA_BAHASA_ASING' => 'Penilaian atasan terhadap kemampuan bahasa asing alumni',
        'EVA_PENGGUNAAN_TEKNOLOGI' => 'Penilaian atasan terhadap penggunaan teknologi modern',
        'EVA_KEMAMPUAN_MANAJERIAL' => 'Penilaian atasan terhadap kemampuan manajerial alumni',
        'EVA_KEMAMPUAN_ANALISIS' => 'Penilaian atasan terhadap kemampuan analisis alumni',
        'EVA_MENULIS_LAPORAN' => 'Penilaian atasan terhadap kemampuan menulis laporan',
        'EVA_INOVASI_KREATIVITAS' => 'Penilaian atasan terhadap inovasi dan kreativitas alumni',
        'EVA_KEPEMIMPINAN' => 'Penilaian atasan terhadap kepemimpinan dan pengambilan keputusan',
        'EVA_BENTUK_PERUSAHAAN' => 'Karakteristik organisasi: bentuk perusahaan / institusi',
        'EVA_SKALA_PERUSAHAAN' => 'Karakteristik organisasi: skala perusahaan / organisasi',
        'EVA_JUMLAH_PEGAWAI' => 'Karakteristik organisasi: jumlah pegawai keseluruhan',
        'EVA_JUMLAH_ALUMNI_UKDW' => 'Karakteristik organisasi: jumlah alumni UKDW yang bekerja di perusahaan',
        'EVA_STANDAR_GAJI_PERTAMA' => 'Karakteristik organisasi: standar gaji pertama lulusan baru',
    ];

    /**
     * Memeriksa apakah suatu kode pertanyaan termasuk kode kanonik yang dilindungi.
     *
     * @param  string|null  $code  Kode pertanyaan yang akan diperiksa.
     * @return bool True jika kode termasuk kode kanonik (profil, analitik, atau evaluasi atasan).
     */
    public static function isCanonicalCode(?string $code): bool
    {
        $normalized = strtoupper(trim((string) $code));
        if ($normalized === '') {
            return false;
        }

        if (preg_match('/^F17[AB][1-7]$/', $normalized) === 1) {
            return true;
        }

        return isset(self::PROFILE_CODE_DESCRIPTIONS[$normalized])
            || isset(self::ANALYTICS_CODE_DESCRIPTIONS[$normalized])
            || isset(self::EVALUATION_CODE_DESCRIPTIONS[$normalized]);
    }

    /**
     * Mengembalikan seluruh daftar kode pertanyaan kanonik yang dilindungi sistem.
     *
     * @return array<int, string>
     */
    public static function allCodes(): array
    {
        $f17Codes = [];
        for ($i = 1; $i <= 7; $i++) {
            $f17Codes[] = "F17A{$i}";
            $f17Codes[] = "F17B{$i}";
        }

        return array_values(array_unique(array_merge(
            array_keys(self::PROFILE_CODE_DESCRIPTIONS),
            array_keys(self::ANALYTICS_CODE_DESCRIPTIONS),
            array_keys(self::EVALUATION_CODE_DESCRIPTIONS),
            $f17Codes
        )));
    }

    /**
     * Mengambil deskripsi arti dari suatu kode pertanyaan kanonik.
     *
     * @param  string|null  $code  Kode pertanyaan.
     * @return string|null Deskripsi singkat arti kode, atau null jika bukan kode kanonik.
     */
    public static function describe(?string $code): ?string
    {
        $normalized = strtoupper(trim((string) $code));

        return self::PROFILE_CODE_DESCRIPTIONS[$normalized]
            ?? self::ANALYTICS_CODE_DESCRIPTIONS[$normalized]
            ?? self::EVALUATION_CODE_DESCRIPTIONS[$normalized]
            ?? null;
    }
}
