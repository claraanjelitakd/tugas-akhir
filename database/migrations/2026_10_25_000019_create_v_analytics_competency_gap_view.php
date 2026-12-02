<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Membuat view pasangan kompetensi F17a dan F17b.
 */
return new class extends Migration
{
    /** Membuat proyeksi khusus indikator gap kompetensi. */
    public function up(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_analytics_competency_gap');
        DB::statement("CREATE VIEW v_analytics_competency_gap AS SELECT * FROM v_analytics_tracer_answers WHERE kode_pertanyaan IN ('F1761', 'F1762', 'F1763', 'F1764', 'F1765', 'F1766', 'F1767', 'F1768', 'F1769', 'F1770', 'F1771', 'F1772', 'F1773', 'F1774', 'F1775', 'F1776', 'F1777', 'F1778', 'F1779', 'F1780', 'F1781', 'F1782')");
    }

    /** Menghapus view gap kompetensi. */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_analytics_competency_gap');
    }
};
