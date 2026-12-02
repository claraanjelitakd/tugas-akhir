<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Membuat database view 'v_alumni_tracer_univ_status' untuk pembacaan data teragregasi aplikasi.
 *
 * Definisi disesuaikan dengan standar instrumen Tracer Study 2026:
 * - Memisahkan status karier 'bekerja', 'wiraswasta', 'pendidikan', 'mencari_kerja', 'belum_memungkinkan'.
 * - F1001 wajib pada 'bekerja' & 'mencari_kerja'; F14 wajib pada 'bekerja', 'wiraswasta', & 'pendidikan'.
 * - F1201, F1761-F1782, dan F21-F37 wajib pada seluruh status aktivitas F8.
 */
return new class extends Migration
{
    /**
     * Membuat view 'v_alumni_tracer_univ_status' setelah tabel sumber tersedia.
     */
    public function up(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_alumni_tracer_univ_status');

        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::statement(<<<'SQL'
CREATE VIEW v_alumni_tracer_univ_status AS
SELECT b.id AS biodata_id,
    CASE status_info.status_karier
        WHEN 'bekerja' THEN tc.count_bekerja
        WHEN 'wiraswasta' THEN tc.count_wiraswasta
        WHEN 'pendidikan' THEN tc.count_pendidikan
        WHEN 'belum_memungkinkan' THEN tc.count_belum
        ELSE tc.count_mencari
    END AS total_mandatory_univ,
    COUNT(DISTINCT CASE
        WHEN sp.wajib = 1 AND q.tipe != 'header' AND q.is_active = 1
         AND q.kode_pertanyaan NOT LIKE 'BIO_%'
         AND (sp.tampil_di IS NULL OR LOWER(sp.tampil_di) NOT IN ('profil', 'profile'))
         AND q.kode_pertanyaan NOT IN ('F1','F2A','F2B','F2C','F2D','F5A0','F5A1','F5A2','F5B','F5C','F5D','F5E','F510','F2E','F2E1','F2E2','F2E3','F2F','F2G','F2H','F1101','F504','F505','F506')
         AND (
            CASE
                WHEN status_info.status_karier = 'wiraswasta' THEN q.kode_pertanyaan NOT IN ('F1001','F4','F6','F7','F7A','F18','F18A','F18B','F18C','F18D')
                WHEN status_info.status_karier = 'pendidikan' THEN q.kode_pertanyaan NOT IN ('F1001','F301','F4','F502','F6','F7','F7A','F15','F16')
                WHEN status_info.status_karier = 'belum_memungkinkan' THEN q.kode_pertanyaan NOT IN ('F1001','F301','F4','F502','F6','F7','F7A','F14','F15','F16','F18','F18A','F18B','F18C','F18D')
                WHEN status_info.status_karier = 'mencari_kerja' THEN q.kode_pertanyaan NOT IN ('F502','F14','F15','F16','F18','F18A','F18B','F18C','F18D')
                ELSE q.kode_pertanyaan NOT IN ('F18','F18A','F18B','F18C','F18D')
            END
         )
         AND ((j.jawaban_teks IS NOT NULL AND TRIM(j.jawaban_teks) != '') OR (j.jawaban_json IS NOT NULL AND j.jawaban_json NOT IN ('','[]','{}')))
        THEN q.id
        ELSE NULL
    END) AS answered_mandatory_univ,
    COUNT(DISTINCT CASE
        WHEN ((j.jawaban_teks IS NOT NULL AND TRIM(j.jawaban_teks) != '') OR (j.jawaban_json IS NOT NULL AND j.jawaban_json NOT IN ('','[]','{}')))
        THEN j.pertanyaan_id
        ELSE NULL
    END) AS total_answered_univ
FROM biodata b
CROSS JOIN (
    SELECT
        (SELECT COUNT(DISTINCT sp.pertanyaan_id)
         FROM kuesioner_section_pertanyaan sp
         INNER JOIN kuesioner_section s ON s.id = sp.section_id
         INNER JOIN kuesioner_pertanyaan q ON q.id = sp.pertanyaan_id
         WHERE s.target = 'univ' AND sp.wajib = 1 AND q.tipe != 'header' AND q.is_active = 1
           AND q.kode_pertanyaan NOT LIKE 'BIO_%'
           AND (sp.tampil_di IS NULL OR LOWER(sp.tampil_di) NOT IN ('profil', 'profile'))
           AND q.kode_pertanyaan NOT IN ('F1','F2A','F2B','F2C','F2D','F5A0','F5A1','F5A2','F5B','F5C','F5D','F5E','F510','F2E','F2E1','F2E2','F2E3','F2F','F2G','F2H','F1101','F504','F505','F506')
           AND q.kode_pertanyaan NOT IN ('F18','F18A','F18B','F18C','F18D')
        ) AS count_bekerja,

        (SELECT COUNT(DISTINCT sp.pertanyaan_id)
         FROM kuesioner_section_pertanyaan sp
         INNER JOIN kuesioner_section s ON s.id = sp.section_id
         INNER JOIN kuesioner_pertanyaan q ON q.id = sp.pertanyaan_id
         WHERE s.target = 'univ' AND sp.wajib = 1 AND q.tipe != 'header' AND q.is_active = 1
           AND q.kode_pertanyaan NOT LIKE 'BIO_%'
           AND (sp.tampil_di IS NULL OR LOWER(sp.tampil_di) NOT IN ('profil', 'profile'))
           AND q.kode_pertanyaan NOT IN ('F1','F2A','F2B','F2C','F2D','F5A0','F5A1','F5A2','F5B','F5C','F5D','F5E','F510','F2E','F2E1','F2E2','F2E3','F2F','F2G','F2H','F1101','F504','F505','F506')
           AND q.kode_pertanyaan NOT IN ('F1001','F4','F6','F7','F7A','F18','F18A','F18B','F18C','F18D')
        ) AS count_wiraswasta,

        (SELECT COUNT(DISTINCT sp.pertanyaan_id)
         FROM kuesioner_section_pertanyaan sp
         INNER JOIN kuesioner_section s ON s.id = sp.section_id
         INNER JOIN kuesioner_pertanyaan q ON q.id = sp.pertanyaan_id
         WHERE s.target = 'univ' AND sp.wajib = 1 AND q.tipe != 'header' AND q.is_active = 1
           AND q.kode_pertanyaan NOT LIKE 'BIO_%'
           AND (sp.tampil_di IS NULL OR LOWER(sp.tampil_di) NOT IN ('profil', 'profile'))
           AND q.kode_pertanyaan NOT IN ('F1','F2A','F2B','F2C','F2D','F5A0','F5A1','F5A2','F5B','F5C','F5D','F5E','F510','F2E','F2E1','F2E2','F2E3','F2F','F2G','F2H','F1101','F504','F505','F506')
           AND q.kode_pertanyaan NOT IN ('F1001','F301','F4','F502','F6','F7','F7A','F15','F16')
        ) AS count_pendidikan,

        (SELECT COUNT(DISTINCT sp.pertanyaan_id)
         FROM kuesioner_section_pertanyaan sp
         INNER JOIN kuesioner_section s ON s.id = sp.section_id
         INNER JOIN kuesioner_pertanyaan q ON q.id = sp.pertanyaan_id
         WHERE s.target = 'univ' AND sp.wajib = 1 AND q.tipe != 'header' AND q.is_active = 1
           AND q.kode_pertanyaan NOT LIKE 'BIO_%'
           AND (sp.tampil_di IS NULL OR LOWER(sp.tampil_di) NOT IN ('profil', 'profile'))
           AND q.kode_pertanyaan NOT IN ('F1','F2A','F2B','F2C','F2D','F5A0','F5A1','F5A2','F5B','F5C','F5D','F5E','F510','F2E','F2E1','F2E2','F2E3','F2F','F2G','F2H','F1101','F504','F505','F506')
           AND q.kode_pertanyaan NOT IN ('F1001','F301','F4','F502','F6','F7','F7A','F14','F15','F16','F18','F18A','F18B','F18C','F18D')
        ) AS count_belum,

        (SELECT COUNT(DISTINCT sp.pertanyaan_id)
         FROM kuesioner_section_pertanyaan sp
         INNER JOIN kuesioner_section s ON s.id = sp.section_id
         INNER JOIN kuesioner_pertanyaan q ON q.id = sp.pertanyaan_id
         WHERE s.target = 'univ' AND sp.wajib = 1 AND q.tipe != 'header' AND q.is_active = 1
           AND q.kode_pertanyaan NOT LIKE 'BIO_%'
           AND (sp.tampil_di IS NULL OR LOWER(sp.tampil_di) NOT IN ('profil', 'profile'))
           AND q.kode_pertanyaan NOT IN ('F1','F2A','F2B','F2C','F2D','F5A0','F5A1','F5A2','F5B','F5C','F5D','F5E','F510','F2E','F2E1','F2E2','F2E3','F2F','F2G','F2H','F1101','F504','F505','F506')
           AND q.kode_pertanyaan NOT IN ('F502','F14','F15','F16','F18','F18A','F18B','F18C','F18D')
        ) AS count_mencari
) tc
LEFT JOIN (
    SELECT
        b_sub.id AS biodata_id,
        CASE
            WHEN b_sub.kategori_pekerjaan LIKE '%Melanjutkan Pendidikan%' OR LOWER(kj8.jawaban_teks) LIKE '%melanjutkan pendidikan%' THEN 'pendidikan'
            WHEN b_sub.kategori_pekerjaan LIKE '%Belum Memungkinkan%' OR b_sub.kategori_pekerjaan = 'Tidak Bekerja' OR LOWER(kj8.jawaban_teks) LIKE '%belum memungkinkan%' THEN 'belum_memungkinkan'
            WHEN b_sub.kategori_pekerjaan LIKE '%Mencari Kerja%' OR LOWER(kj8.jawaban_teks) LIKE '%mencari kerja%' OR LOWER(kj8.jawaban_teks) LIKE '%mencari pekerjaan%' THEN 'mencari_kerja'
            WHEN b_sub.kategori_pekerjaan LIKE '%Wiraswasta%' OR LOWER(kj8.jawaban_teks) LIKE '%wiraswasta%' THEN 'wiraswasta'
            ELSE 'bekerja'
        END AS status_karier
    FROM biodata b_sub
    LEFT JOIN (
        SELECT biodata_id, MAX(jawaban_teks) AS jawaban_teks
        FROM kuesioner_jawaban
        WHERE kode_pertanyaan = 'F8'
        GROUP BY biodata_id
    ) kj8 ON kj8.biodata_id = b_sub.id
) status_info ON status_info.biodata_id = b.id
LEFT JOIN (
    SELECT kj.biodata_id, kj.pertanyaan_id, kj.section_id, kj.jawaban_teks, kj.jawaban_json
    FROM kuesioner_jawaban kj
    INNER JOIN kuesioner_section ks ON ks.id = kj.section_id
    WHERE ks.target = 'univ'
) j ON j.biodata_id = b.id
LEFT JOIN kuesioner_pertanyaan q ON j.pertanyaan_id = q.id
LEFT JOIN kuesioner_section_pertanyaan sp ON sp.pertanyaan_id = q.id
GROUP BY b.id, status_info.status_karier;
SQL
            );
        } else {
            DB::statement(<<<'SQL'
CREATE VIEW `v_alumni_tracer_univ_status` AS
SELECT `b`.`id` AS `biodata_id`,
    MAX(CASE `status_info`.`status_karier`
        WHEN 'bekerja' THEN `target_counts`.`count_bekerja`
        WHEN 'wiraswasta' THEN `target_counts`.`count_wiraswasta`
        WHEN 'pendidikan' THEN `target_counts`.`count_pendidikan`
        WHEN 'belum_memungkinkan' THEN `target_counts`.`count_belum`
        ELSE `target_counts`.`count_mencari`
    END) AS `total_mandatory_univ`,
    COUNT(DISTINCT CASE
        WHEN `sp`.`wajib` = 1 AND `q`.`tipe` <> 'header' AND `q`.`is_active` = 1
         AND `q`.`kode_pertanyaan` NOT LIKE 'BIO_%'
         AND (`sp`.`tampil_di` IS NULL OR LOWER(`sp`.`tampil_di`) NOT IN ('profil', 'profile'))
         AND `q`.`kode_pertanyaan` NOT IN ('F1','F2A','F2B','F2C','F2D','F5A0','F5A1','F5A2','F5B','F5C','F5D','F5E','F510','F2E','F2E1','F2E2','F2E3','F2F','F2G','F2H','F1101','F504','F505','F506')
         AND (
            CASE
                WHEN `status_info`.`status_karier` = 'wiraswasta' THEN `q`.`kode_pertanyaan` NOT IN ('F1001','F4','F6','F7','F7A','F18','F18A','F18B','F18C','F18D')
                WHEN `status_info`.`status_karier` = 'pendidikan' THEN `q`.`kode_pertanyaan` NOT IN ('F1001','F301','F4','F502','F6','F7','F7A','F15','F16')
                WHEN `status_info`.`status_karier` = 'belum_memungkinkan' THEN `q`.`kode_pertanyaan` NOT IN ('F1001','F301','F4','F502','F6','F7','F7A','F14','F15','F16','F18','F18A','F18B','F18C','F18D')
                WHEN `status_info`.`status_karier` = 'mencari_kerja' THEN `q`.`kode_pertanyaan` NOT IN ('F502','F14','F15','F16','F18','F18A','F18B','F18C','F18D')
                ELSE `q`.`kode_pertanyaan` NOT IN ('F18','F18A','F18B','F18C','F18D')
            END
         )
         AND ((`j`.`jawaban_teks` IS NOT NULL AND TRIM(`j`.`jawaban_teks`) <> '') OR (`j`.`jawaban_json` IS NOT NULL AND `j`.`jawaban_json` NOT IN ('','[]','{}')))
        THEN `q`.`id`
        ELSE NULL
    END) AS `answered_mandatory_univ`,
    COUNT(DISTINCT CASE
        WHEN ((`j`.`jawaban_teks` IS NOT NULL AND TRIM(`j`.`jawaban_teks`) <> '') OR (`j`.`jawaban_json` IS NOT NULL AND `j`.`jawaban_json` NOT IN ('','[]','{}')))
        THEN `j`.`pertanyaan_id`
        ELSE NULL
    END) AS `total_answered_univ`
FROM `biodata` `b`
CROSS JOIN (
    SELECT
        (SELECT COUNT(DISTINCT `sp`.`pertanyaan_id`)
         FROM `kuesioner_section_pertanyaan` `sp`
         INNER JOIN `kuesioner_section` `s` ON `s`.`id` = `sp`.`section_id`
         INNER JOIN `kuesioner_pertanyaan` `q` ON `q`.`id` = `sp`.`pertanyaan_id`
         WHERE `s`.`target` = 'univ' AND `sp`.`wajib` = 1 AND `q`.`tipe` <> 'header' AND `q`.`is_active` = 1
           AND `q`.`kode_pertanyaan` NOT LIKE 'BIO_%'
           AND (`sp`.`tampil_di` IS NULL OR LOWER(`sp`.`tampil_di`) NOT IN ('profil', 'profile'))
           AND `q`.`kode_pertanyaan` NOT IN ('F1','F2A','F2B','F2C','F2D','F5A0','F5A1','F5A2','F5B','F5C','F5D','F5E','F510','F2E','F2E1','F2E2','F2E3','F2F','F2G','F2H','F1101','F504','F505','F506')
           AND `q`.`kode_pertanyaan` NOT IN ('F18','F18A','F18B','F18C','F18D')
        ) AS `count_bekerja`,

        (SELECT COUNT(DISTINCT `sp`.`pertanyaan_id`)
         FROM `kuesioner_section_pertanyaan` `sp`
         INNER JOIN `kuesioner_section` `s` ON `s`.`id` = `sp`.`section_id`
         INNER JOIN `kuesioner_pertanyaan` `q` ON `q`.`id` = `sp`.`pertanyaan_id`
         WHERE `s`.`target` = 'univ' AND `sp`.`wajib` = 1 AND `q`.`tipe` <> 'header' AND `q`.`is_active` = 1
           AND `q`.`kode_pertanyaan` NOT LIKE 'BIO_%'
           AND (`sp`.`tampil_di` IS NULL OR LOWER(`sp`.`tampil_di`) NOT IN ('profil', 'profile'))
           AND `q`.`kode_pertanyaan` NOT IN ('F1','F2A','F2B','F2C','F2D','F5A0','F5A1','F5A2','F5B','F5C','F5D','F5E','F510','F2E','F2E1','F2E2','F2E3','F2F','F2G','F2H','F1101','F504','F505','F506')
           AND `q`.`kode_pertanyaan` NOT IN ('F1001','F4','F6','F7','F7A','F18','F18A','F18B','F18C','F18D')
        ) AS `count_wiraswasta`,

        (SELECT COUNT(DISTINCT `sp`.`pertanyaan_id`)
         FROM `kuesioner_section_pertanyaan` `sp`
         INNER JOIN `kuesioner_section` `s` ON `s`.`id` = `sp`.`section_id`
         INNER JOIN `kuesioner_pertanyaan` `q` ON `q`.`id` = `sp`.`pertanyaan_id`
         WHERE `s`.`target` = 'univ' AND `sp`.`wajib` = 1 AND `q`.`tipe` <> 'header' AND `q`.`is_active` = 1
           AND `q`.`kode_pertanyaan` NOT LIKE 'BIO_%'
           AND (`sp`.`tampil_di` IS NULL OR LOWER(`sp`.`tampil_di`) NOT IN ('profil', 'profile'))
           AND `q`.`kode_pertanyaan` NOT IN ('F1','F2A','F2B','F2C','F2D','F5A0','F5A1','F5A2','F5B','F5C','F5D','F5E','F510','F2E','F2E1','F2E2','F2E3','F2F','F2G','F2H','F1101','F504','F505','F506')
           AND `q`.`kode_pertanyaan` NOT IN ('F1001','F301','F4','F502','F6','F7','F7A','F15','F16')
        ) AS `count_pendidikan`,

        (SELECT COUNT(DISTINCT `sp`.`pertanyaan_id`)
         FROM `kuesioner_section_pertanyaan` `sp`
         INNER JOIN `kuesioner_section` `s` ON `s`.`id` = `sp`.`section_id`
         INNER JOIN `kuesioner_pertanyaan` `q` ON `q`.`id` = `sp`.`pertanyaan_id`
         WHERE `s`.`target` = 'univ' AND `sp`.`wajib` = 1 AND `q`.`tipe` <> 'header' AND `q`.`is_active` = 1
           AND `q`.`kode_pertanyaan` NOT LIKE 'BIO_%'
           AND (`sp`.`tampil_di` IS NULL OR LOWER(`sp`.`tampil_di`) NOT IN ('profil', 'profile'))
           AND `q`.`kode_pertanyaan` NOT IN ('F1','F2A','F2B','F2C','F2D','F5A0','F5A1','F5A2','F5B','F5C','F5D','F5E','F510','F2E','F2E1','F2E2','F2E3','F2F','F2G','F2H','F1101','F504','F505','F506')
           AND `q`.`kode_pertanyaan` NOT IN ('F1001','F301','F4','F502','F6','F7','F7A','F14','F15','F16','F18','F18A','F18B','F18C','F18D')
        ) AS `count_belum`,

        (SELECT COUNT(DISTINCT `sp`.`pertanyaan_id`)
         FROM `kuesioner_section_pertanyaan` `sp`
         INNER JOIN `kuesioner_section` `s` ON `s`.`id` = `sp`.`section_id`
         INNER JOIN `kuesioner_pertanyaan` `q` ON `q`.`id` = `sp`.`pertanyaan_id`
         WHERE `s`.`target` = 'univ' AND `sp`.`wajib` = 1 AND `q`.`tipe` <> 'header' AND `q`.`is_active` = 1
           AND `q`.`kode_pertanyaan` NOT LIKE 'BIO_%'
           AND (`sp`.`tampil_di` IS NULL OR LOWER(`sp`.`tampil_di`) NOT IN ('profil', 'profile'))
           AND `q`.`kode_pertanyaan` NOT IN ('F1','F2A','F2B','F2C','F2D','F5A0','F5A1','F5A2','F5B','F5C','F5D','F5E','F510','F2E','F2E1','F2E2','F2E3','F2F','F2G','F2H','F1101','F504','F505','F506')
           AND `q`.`kode_pertanyaan` NOT IN ('F502','F14','F15','F16','F18','F18A','F18B','F18C','F18D')
        ) AS `count_mencari`
) `target_counts`
LEFT JOIN (
    SELECT
        `b_sub`.`id` AS `biodata_id`,
        CASE
            WHEN `b_sub`.`kategori_pekerjaan` LIKE '%Melanjutkan Pendidikan%' OR LOWER(`kj8`.`jawaban_teks`) LIKE '%melanjutkan pendidikan%' THEN 'pendidikan'
            WHEN `b_sub`.`kategori_pekerjaan` LIKE '%Belum Memungkinkan%' OR `b_sub`.`kategori_pekerjaan` = 'Tidak Bekerja' OR LOWER(`kj8`.`jawaban_teks`) LIKE '%belum memungkinkan%' THEN 'belum_memungkinkan'
            WHEN `b_sub`.`kategori_pekerjaan` LIKE '%Mencari Kerja%' OR LOWER(`kj8`.`jawaban_teks`) LIKE '%mencari kerja%' OR LOWER(`kj8`.`jawaban_teks`) LIKE '%mencari pekerjaan%' THEN 'mencari_kerja'
            WHEN `b_sub`.`kategori_pekerjaan` LIKE '%Wiraswasta%' OR LOWER(`kj8`.`jawaban_teks`) LIKE '%wiraswasta%' THEN 'wiraswasta'
            ELSE 'bekerja'
        END AS `status_karier`
    FROM `biodata` `b_sub`
    LEFT JOIN (
        SELECT `biodata_id`, MAX(`jawaban_teks`) AS `jawaban_teks`
        FROM `kuesioner_jawaban`
        WHERE `kode_pertanyaan` = 'F8'
        GROUP BY `biodata_id`
    ) `kj8` ON `kj8`.`biodata_id` = `b_sub`.`id`
) `status_info` ON `status_info`.`biodata_id` = `b`.`id`
LEFT JOIN (
    SELECT `kj`.`biodata_id`, `kj`.`pertanyaan_id`, `kj`.`section_id`, `kj`.`jawaban_teks`, `kj`.`jawaban_json`
    FROM `kuesioner_jawaban` `kj`
    INNER JOIN `kuesioner_section` `ks` ON `ks`.`id` = `kj`.`section_id`
    WHERE `ks`.`target` = 'univ'
) `j` ON `j`.`biodata_id` = `b`.`id`
LEFT JOIN `kuesioner_pertanyaan` `q` ON `j`.`pertanyaan_id` = `q`.`id`
LEFT JOIN `kuesioner_section_pertanyaan` `sp` ON `sp`.`pertanyaan_id` = `q`.`id`
GROUP BY `b`.`id`, `status_info`.`status_karier`;
SQL
            );
        }
    }

    /**
     * Menghapus view saat migration dibatalkan.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_alumni_tracer_univ_status');
    }
};
