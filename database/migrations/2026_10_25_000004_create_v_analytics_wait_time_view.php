<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Membuat view waktu tunggu kerja setelah percabangan F504.
 */
return new class extends Migration
{
    /**
     * Membuat satu baris waktu tunggu per alumni dari F502 atau F506.
     */
    public function up(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_analytics_wait_time');
        DB::statement(<<<'SQL'
CREATE VIEW v_analytics_wait_time AS
SELECT
    population.*,
    CAST(NULLIF(f502.answer, '') AS DECIMAL(10,2)) AS wait_months,
    CASE
        WHEN NULLIF(f502.answer, '') IS NOT NULL THEN 'F502'
        ELSE NULL
    END AS wait_source
FROM v_analytics_population AS population
LEFT JOIN (
    SELECT answers.biodata_id, answers.answer
    FROM v_analytics_tracer_answers AS answers
    WHERE answers.kode_pertanyaan = 'F502'
) AS f502 ON f502.biodata_id = population.biodata_id
SQL);
    }

    /**
     * Menghapus view waktu tunggu saat migration dibatalkan.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_analytics_wait_time');
    }
};
