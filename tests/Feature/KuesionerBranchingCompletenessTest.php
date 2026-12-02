<?php

namespace Tests\Feature;

use App\Models\Biodata;
use App\Models\DataAkademik;
use App\Models\KuesionerJawaban;
use App\Models\KuesionerPertanyaan;
use App\Models\KuesionerSection;
use App\Models\Perusahaan;
use App\Models\Prodi;
use App\Models\User;
use App\Services\Kuesioner\KelengkapanTracerService;
use Database\Seeders\KuesionerSeeder;
use Database\Seeders\UnifiedKuesionerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KuesionerBranchingCompletenessTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Biodata $biodata;

    protected int $univSectionId;

    protected function setUp(): void
    {
        parent::setUp();

        $prodi = Prodi::create([
            'kode_prodi' => '72',
            'nama_prodi' => 'Sistem Informasi',
        ]);

        $this->user = User::create([
            'username' => '72220099',
            'name' => 'Testing Alumni',
            'email' => 'alumni@example.com',
            'password' => Hash::make('password123'),
            'role' => 'alumni',
            'must_change_password' => false,
        ]);

        DataAkademik::create([
            'nim' => '72220099',
            'nama' => 'Testing Alumni',
            'email_pribadi' => 'alumni.personal@example.com',
            'tanggal_lahir' => '2001-05-15',
            'jenis_kelamin' => 'Laki-laki',
            'nomor_telepon' => '081234567890',
            'alamat_saat_ini' => 'Jl. Solo Km 10',
            'ip_kumulatif' => 3.80,
            'tahun_akademik_lulus' => 'Gasal 2025/2026',
            'tahun_lulus' => '2026',
        ]);

        $perusahaan = Perusahaan::create([
            'nama_perusahaan' => 'PT Tech Global',
            'alamat' => 'Jl. Sudirman No. 10',
            'skala' => 'Nasional',
        ]);

        $this->biodata = Biodata::create([
            'user_id' => $this->user->id,
            'nim' => '72220099',
            'nama' => 'Testing Alumni',
            'kode_prodi' => $prodi->kode_prodi,
            'posisi_jabatan' => 'Software Engineer',
            'skills' => 'Web Development',
            'experience' => 'Cloud Computing',
            'linkedin_url' => 'https://linkedin.com/in/test',
            'linkedin_username' => 'test',
            'instagram_url' => 'https://instagram.com/test',
            'facebook_url' => 'https://facebook.com/test',
            'zipcode' => '55281',
            'perusahaan_id' => $perusahaan->id,
            'tahun_lulus' => '2026',
        ]);

        $this->seed([
            KuesionerSeeder::class,
            UnifiedKuesionerSeeder::class,
        ]);

        $univSection = KuesionerSection::where('target', 'univ')->first();
        $this->univSectionId = $univSection?->id ?: 1;
    }

    private function saveAnswer(string $code, mixed $val): void
    {
        $q = KuesionerPertanyaan::where('kode_pertanyaan', $code)->with('opsi')->first();
        if (! $q) {
            return;
        }

        $opsi = is_array($val)
            ? null
            : $q->opsi->first(fn ($o) => mb_strtolower(trim($o->label)) === mb_strtolower(trim((string) $val)));

        KuesionerJawaban::updateOrCreate(
            [
                'responden_type' => 'alumni',
                'biodata_id' => $this->biodata->id,
                'pertanyaan_id' => $q->id,
            ],
            [
                'evaluasi_atasan_id' => null,
                'section_id' => $this->univSectionId,
                'kode_pertanyaan' => $q->kode_pertanyaan,
                'opsi_id' => $opsi?->id,
                'kode_opsi' => $opsi?->kode_opsi,
                'jawaban_teks' => is_string($val) ? $val : json_encode($val),
                'jawaban_json' => is_array($val) ? $val : null,
            ]
        );
    }

    /**
     * Mengisi seluruh butir kompetensi F1761-F1782 dan metode pembelajaran F21-F37.
     *
     * @return array<string, string>
     */
    private function commonCompetencyAndLearningAnswers(string $competencyScore = '4'): array
    {
        $answers = [];

        $f17Questions = KuesionerPertanyaan::where('is_active', true)
            ->where('kode_pertanyaan', 'LIKE', 'F17%')
            ->where('tipe', '!=', 'header')
            ->get();

        foreach ($f17Questions as $q) {
            $answers[$q->kode_pertanyaan] = $competencyScore;
        }

        for ($i = 21; $i <= 37; $i++) {
            $answers['F'.$i] = 'Cukup';
        }

        return $answers;
    }

    public function test_working_alumni_with_f504_yes_reaches_100_percent(): void
    {
        $answers = array_merge([
            'F8' => 'Bekerja (penuh waktu/paruh waktu)',
            'F301' => 'Perkiraan bulan sebelum lulus: 2',
            'F4' => ['Mencari lewat internet/media sosial/job portal'],
            'F502' => '0',
            'F6' => '5',
            'F7' => '3',
            'F7A' => '2',
            'F1001' => 'Tidak',
            'F1201' => 'Biaya sendiri/keluarga',
            'F14' => 'Sangat relevan',
            'F15' => 'Tingkat yang sama',
            'F16' => ['Pekerjaan saya saat ini sudah relevan dengan pendidikan saya.'],
        ], $this->commonCompetencyAndLearningAnswers('4'));

        foreach ($answers as $code => $val) {
            $this->saveAnswer($code, $val);
        }

        $eval = KelengkapanTracerService::evaluasiKuesionerWajib($this->biodata);

        $this->assertTrue($eval['is_complete'], 'Missing questions: '.json_encode($eval['missing_questions']));
        $this->assertEquals(100, $eval['percentage'], 'Persentase kuesioner harus 100%.');
        $this->assertEmpty($eval['missing_questions'], 'Tidak boleh ada pertanyaan missing untuk alur yang valid.');
    }

    public function test_further_study_alumni_reaches_100_percent(): void
    {
        $answers = array_merge([
            'F8' => 'Melanjutkan pendidikan',
            'F18A' => 'Biaya Sendiri',
            'F18B' => 'Universitas Gadjah Mada',
            'F18C' => 'Magister Ilmu Komputer',
            'F18D' => '2026-09-01',
            'F1201' => 'Biaya sendiri/keluarga',
            'F14' => 'Sangat relevan',
        ], $this->commonCompetencyAndLearningAnswers('4'));

        foreach ($answers as $code => $val) {
            $this->saveAnswer($code, $val);
        }

        $eval = KelengkapanTracerService::evaluasiKuesionerWajib($this->biodata);

        $this->assertTrue($eval['is_complete'], 'Missing questions for studi lanjut: '.json_encode($eval['missing_questions']));
        $this->assertEquals(100, $eval['percentage'], 'Persentase kuesioner studi lanjut harus 100%.');
        $this->assertEmpty($eval['missing_questions']);

        $univStatus = DB::table('v_alumni_tracer_univ_status')->where('biodata_id', $this->biodata->id)->first();
        $this->assertNotNull($univStatus);
        $this->assertEquals($univStatus->total_mandatory_univ, $univStatus->answered_mandatory_univ, 'Total mandatory dan answered pada view harus 100% sama untuk studi lanjut.');
    }

    public function test_unemployed_not_seeking_alumni_reaches_100_percent(): void
    {
        $answers = array_merge([
            'F8' => 'Belum memungkinkan bekerja (sakit, mengurus keluarga, dan/atau alasan lainnya)',
            'F1201' => 'Biaya sendiri/keluarga',
        ], $this->commonCompetencyAndLearningAnswers('3'));

        foreach ($answers as $code => $val) {
            $this->saveAnswer($code, $val);
        }

        $eval = KelengkapanTracerService::evaluasiKuesionerWajib($this->biodata);

        $this->assertTrue($eval['is_complete'], 'Missing questions: '.json_encode($eval['missing_questions']));
        $this->assertEquals(100, $eval['percentage']);
        $this->assertEmpty($eval['missing_questions']);
    }

    public function test_working_alumni_with_f504_no_reaches_100_percent(): void
    {
        $answers = array_merge([
            'F8' => 'Wiraswasta/wirausaha/pekerja lepas',
            'F301' => 'Perkiraan bulan sesudah lulus: 3',
            'F502' => '8',
            'F1201' => 'Biaya sendiri/keluarga',
            'F14' => 'Relevan',
            'F15' => 'Tingkat yang sama',
            'F16' => ['Pekerjaan saya saat ini sudah relevan dengan pendidikan saya.'],
        ], $this->commonCompetencyAndLearningAnswers('5'));

        foreach ($answers as $code => $val) {
            $this->saveAnswer($code, $val);
        }

        $eval = KelengkapanTracerService::evaluasiKuesionerWajib($this->biodata);

        $this->assertTrue($eval['is_complete'], 'Missing questions for Wiraswasta: '.json_encode($eval['missing_questions']));
        $this->assertEquals(100, $eval['percentage']);
        $this->assertEmpty($eval['missing_questions']);
    }

    public function test_job_seeking_alumni_profile_and_kuesioner_reaches_100_percent(): void
    {
        $this->biodata->update([
            'kategori_pekerjaan' => 'Mencari Kerja',
            'nomor_telepon' => '081234567890',
            'alamat_saat_ini' => 'Jl. Solo Km 10',
            'email_pribadi' => 'alumni.personal@example.com',
            'perusahaan_id' => null,
            'atasan_id' => null,
        ]);

        $evalProfil = KelengkapanTracerService::evaluasiProfil($this->biodata);
        $this->assertTrue($evalProfil['is_complete'], 'Profil alumni pencari kerja harus lengkap: '.json_encode($evalProfil['missing_fields']));

        $answers = array_merge([
            'F8' => 'Tidak bekerja tetapi sedang mencari pekerjaan',
            'F301' => 'Perkiraan bulan sesudah lulus: 1',
            'F4' => ['Mencari lewat internet/media sosial/job portal'],
            'F6' => '10',
            'F7' => '4',
            'F7A' => '2',
            'F1001' => 'Ya, tapi saya belum pasti akan bekerja dalam 2 minggu ke depan',
            'F1201' => 'Biaya sendiri/keluarga',
        ], $this->commonCompetencyAndLearningAnswers('4'));

        foreach ($answers as $code => $val) {
            $this->saveAnswer($code, $val);
        }

        $evalKuesioner = KelengkapanTracerService::evaluasiKuesionerWajib($this->biodata);

        $this->assertTrue($evalKuesioner['is_complete'], 'Missing questions pencari kerja: '.json_encode($evalKuesioner['missing_questions']));
        $this->assertEquals(100, $evalKuesioner['percentage']);
        $this->assertEmpty($evalKuesioner['missing_questions']);
    }
}
