<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Edukasi;
use App\Models\Feedback;
use App\Models\Jawaban;
use App\Models\Laporan;
use App\Models\Masyarakat;
use App\Models\Soal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PreventDuplicateSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_duplicate_laporan_submission_within_cooldown_is_blocked_and_reports_remaining_seconds(): void
    {
        $this->freezeTime();
        Storage::fake('public');
        $masyarakat = $this->createMasyarakat();

        $payload = [
            'judul_laporan' => 'Tumpukan Sampah di Jalan Melati',
            'nama_pelapor' => 'Budi Santoso',
            'lokasi' => 'Jl. Melati RT 02 RW 05',
            'kategori' => 'Sampah Liar',
            'deskripsi' => 'Sampah menumpuk di dekat saluran air sejak pagi.',
            'bukti' => UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg'),
        ];

        $firstResponse = $this->actingAs($masyarakat, 'web')
            ->from(route('dashboard', ['tab' => 'laporan']))
            ->post(route('dashboard.laporan.store'), $payload);

        $firstResponse->assertRedirect(route('dashboard', ['tab' => 'laporan']));
        $this->assertSame(1, Laporan::count());

        $this->travel(3)->seconds();

        $duplicatePayload = $payload;
        $duplicatePayload['bukti'] = UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg');

        $secondResponse = $this->actingAs($masyarakat, 'web')
            ->from(route('dashboard', ['tab' => 'laporan']))
            ->post(route('dashboard.laporan.store'), $duplicatePayload);

        $secondResponse->assertRedirect(route('dashboard', ['tab' => 'laporan']));
        $secondResponse->assertSessionHas('cooldown_seconds', 7);
        $secondResponse->assertSessionHas(
            'error',
            'Data yang sama baru saja dikirim. Silakan tunggu 7 detik sebelum mengirim ulang.'
        );
        $this->assertSame(1, Laporan::count());
    }

    public function test_identical_feedback_submission_succeeds_after_cooldown_expires(): void
    {
        $this->freezeTime();
        $masyarakat = $this->createMasyarakat();

        $payload = [
            'nama' => 'Budi Santoso',
            'pesan' => 'Tampilan aplikasi sudah rapi dan mudah digunakan.',
        ];

        $firstResponse = $this->actingAs($masyarakat, 'web')
            ->post(route('dashboard.feedback.store'), $payload);

        $firstResponse->assertRedirect(route('dashboard', ['tab' => 'laporan']));
        $this->assertSame(1, Feedback::count());

        $this->travel(11)->seconds();

        $secondResponse = $this->actingAs($masyarakat, 'web')
            ->post(route('dashboard.feedback.store'), $payload);

        $secondResponse->assertRedirect(route('dashboard', ['tab' => 'laporan']));
        $secondResponse->assertSessionMissing('cooldown_seconds');
        $this->assertSame(2, Feedback::count());
    }

    public function test_different_feedback_payload_from_same_user_is_allowed_within_cooldown(): void
    {
        $this->freezeTime();
        $masyarakat = $this->createMasyarakat();

        $this->actingAs($masyarakat, 'web')
            ->post(route('dashboard.feedback.store'), [
                'nama' => 'Budi Santoso',
                'pesan' => 'Masukan pertama untuk fitur materi.',
            ])
            ->assertRedirect(route('dashboard', ['tab' => 'laporan']));

        $secondResponse = $this->actingAs($masyarakat, 'web')
            ->post(route('dashboard.feedback.store'), [
                'nama' => 'Budi Santoso',
                'pesan' => 'Masukan kedua untuk fitur kuis.',
            ]);

        $secondResponse->assertRedirect(route('dashboard', ['tab' => 'laporan']));
        $secondResponse->assertSessionMissing('cooldown_seconds');
        $this->assertSame(2, Feedback::count());
    }

    public function test_identical_feedback_payload_from_different_users_is_allowed_within_cooldown(): void
    {
        $this->freezeTime();
        $firstUser = $this->createMasyarakat('warga1@ecolearn.test', 'Warga Satu');
        $secondUser = $this->createMasyarakat('warga2@ecolearn.test', 'Warga Dua');

        $payload = [
            'nama' => 'Warga Peduli',
            'pesan' => 'Terima kasih atas informasi kebersihan lingkungan.',
        ];

        $this->actingAs($firstUser, 'web')
            ->post(route('dashboard.feedback.store'), $payload)
            ->assertRedirect(route('dashboard', ['tab' => 'laporan']));

        $secondResponse = $this->actingAs($secondUser, 'web')
            ->post(route('dashboard.feedback.store'), $payload);

        $secondResponse->assertRedirect(route('dashboard', ['tab' => 'laporan']));
        $secondResponse->assertSessionMissing('cooldown_seconds');
        $this->assertSame(2, Feedback::count());
    }

    public function test_validation_failure_releases_cooldown_and_subsequent_valid_submission_enforces_cooldown(): void
    {
        $this->freezeTime();
        $admin = $this->createAdmin();

        $invalidPayload = [
            'judul_edukasi' => '',
            'isi_materi' => 'Isi materi yang panjangnya sudah melebihi sepuluh karakter.',
        ];

        $firstInvalid = $this->actingAs($admin, 'admin')
            ->from(route('edukasi.create'))
            ->post(route('edukasi.store'), $invalidPayload);

        $firstInvalid->assertRedirect(route('edukasi.create'));
        $firstInvalid->assertSessionHasErrors(['judul_edukasi']);
        $firstInvalid->assertSessionMissing('cooldown_seconds');

        $secondInvalid = $this->actingAs($admin, 'admin')
            ->from(route('edukasi.create'))
            ->post(route('edukasi.store'), $invalidPayload);

        $secondInvalid->assertRedirect(route('edukasi.create'));
        $secondInvalid->assertSessionHasErrors(['judul_edukasi']);
        $secondInvalid->assertSessionMissing('cooldown_seconds');
        $this->assertSame(0, Edukasi::count());

        $validPayload = [
            'judul_edukasi' => 'Pengolahan Sampah Rumah Tangga',
            'isi_materi' => 'Memilah sampah sejak dari rumah memudahkan proses kompos dan daur ulang.',
        ];

        $validResponse = $this->actingAs($admin, 'admin')
            ->from(route('edukasi.create'))
            ->post(route('edukasi.store'), $validPayload);

        $validResponse->assertRedirect(route('edukasi.index'));
        $validResponse->assertSessionHas('success', 'Materi edukasi berhasil ditambahkan!');
        $this->assertSame(1, Edukasi::count());

        $duplicateValidResponse = $this->actingAs($admin, 'admin')
            ->from(route('edukasi.create'))
            ->post(route('edukasi.store'), $validPayload);

        $duplicateValidResponse->assertRedirect(route('edukasi.create'));
        $duplicateValidResponse->assertSessionHas('cooldown_seconds', 10);
        $this->assertSame(1, Edukasi::count());
    }

    public function test_duplicate_submissions_are_blocked_across_quiz_and_admin_forms(): void
    {
        $this->freezeTime();
        $masyarakat = $this->createMasyarakat();
        $admin = $this->createAdmin();

        $soal = Soal::create([
            'pertanyaan' => 'Apa warna tempat sampah organik?',
            'opsi_a' => 'Merah',
            'opsi_b' => 'Hijau',
            'opsi_c' => 'Kuning',
            'opsi_d' => 'Abu-abu',
            'jawaban_benar' => 'B',
        ]);

        // Jawaban salah tetap tersimpan dengan flash error, sehingga duplikatnya harus tetap diblokir
        $quizPayload = ['answers' => [$soal->id_soal => 'A']];

        $this->actingAs($masyarakat, 'web')
            ->from(route('dashboard', ['tab' => 'kuis']))
            ->post(route('dashboard.kuis.submit'), $quizPayload)
            ->assertRedirect(route('dashboard', ['tab' => 'kuis']));

        $quizDuplicate = $this->actingAs($masyarakat, 'web')
            ->from(route('dashboard', ['tab' => 'kuis']))
            ->post(route('dashboard.kuis.submit'), $quizPayload);

        $quizDuplicate->assertRedirect(route('dashboard', ['tab' => 'kuis']));
        $quizDuplicate->assertSessionHas('cooldown_seconds', 10);
        $this->assertSame(1, Jawaban::count());

        $adminMateriPayload = [
            'judul_edukasi' => 'Bank Sampah Komunitas',
            'isi_materi' => 'Bank sampah membantu warga menukar sampah terpilah menjadi nilai ekonomi.',
        ];

        $this->actingAs($admin, 'admin')
            ->from(route('admin.dashboard', ['tab' => 'kelola-materi']))
            ->post(route('admin.materi.save'), $adminMateriPayload)
            ->assertRedirect(route('admin.dashboard', ['tab' => 'kelola-materi']));

        $adminMateriDuplicate = $this->actingAs($admin, 'admin')
            ->from(route('admin.dashboard', ['tab' => 'kelola-materi']))
            ->post(route('admin.materi.save'), $adminMateriPayload);

        $adminMateriDuplicate->assertRedirect(route('admin.dashboard', ['tab' => 'kelola-materi']));
        $adminMateriDuplicate->assertSessionHas('cooldown_seconds', 10);
        $this->assertSame(1, Edukasi::count());

        $adminQuizPayload = [
            'pertanyaan' => 'Apa kepanjangan dari 3R?',
            'opsi_a' => 'Reduce, Reuse, Recycle',
            'opsi_b' => 'Remove, Rebuild, Repair',
            'opsi_c' => 'Read, Run, Rest',
            'opsi_d' => 'Reuse, Renew, Return',
            'jawaban_benar' => 'A',
        ];

        $this->actingAs($admin, 'admin')
            ->from(route('admin.dashboard', ['tab' => 'kelola-kuis']))
            ->post(route('admin.kuis.store'), $adminQuizPayload)
            ->assertRedirect(route('admin.dashboard', ['tab' => 'kelola-kuis']));

        $adminQuizDuplicate = $this->actingAs($admin, 'admin')
            ->from(route('admin.dashboard', ['tab' => 'kelola-kuis']))
            ->post(route('admin.kuis.store'), $adminQuizPayload);

        $adminQuizDuplicate->assertRedirect(route('admin.dashboard', ['tab' => 'kelola-kuis']));
        $adminQuizDuplicate->assertSessionHas('cooldown_seconds', 10);
        $this->assertSame(2, Soal::count());

        $resourceMateriPayload = [
            'judul_edukasi' => 'Sanitasi Air Bersih',
            'isi_materi' => 'Menjaga jarak sumber air bersih dari limbah mencegah pencemaran lingkungan.',
        ];

        $this->actingAs($admin, 'admin')
            ->from(route('edukasi.create'))
            ->post(route('edukasi.store'), $resourceMateriPayload)
            ->assertRedirect(route('edukasi.index'));

        $resourceMateriDuplicate = $this->actingAs($admin, 'admin')
            ->from(route('edukasi.create'))
            ->post(route('edukasi.store'), $resourceMateriPayload);

        $resourceMateriDuplicate->assertRedirect(route('edukasi.create'));
        $resourceMateriDuplicate->assertSessionHas('cooldown_seconds', 10);
        $this->assertSame(2, Edukasi::count());
    }

    public function test_duplicate_api_edukasi_store_returns_429_with_retry_after_and_cooldown_seconds(): void
    {
        $this->freezeTime();
        $admin = $this->createAdmin();
        $token = $admin->createToken('api-token', ['role:admin'])->plainTextToken;

        $payload = [
            'judul_edukasi' => 'Pengelolaan Limbah Cair',
            'isi_materi' => 'Limbah cair rumah tangga perlu disaring sebelum dialirkan ke saluran umum.',
        ];

        $firstResponse = $this->withToken($token)
            ->postJson('/api/edukasi', $payload);

        $firstResponse->assertCreated();
        $this->assertSame(1, Edukasi::count());

        $this->travel(4)->seconds();

        $secondResponse = $this->withToken($token)
            ->postJson('/api/edukasi', $payload);

        $secondResponse->assertTooManyRequests();
        $secondResponse->assertHeader('Retry-After', '6');
        $secondResponse->assertJson([
            'status' => 'error',
            'message' => 'Data yang sama baru saja dikirim. Silakan tunggu 6 detik sebelum mengirim ulang.',
            'cooldown_seconds' => 6,
        ]);
        $this->assertSame(1, Edukasi::count());
    }

    public function test_views_include_form_guard_script_and_render_cooldown_information(): void
    {
        $masyarakat = $this->createMasyarakat();
        $admin = $this->createAdmin();

        $userDash = $this->actingAs($masyarakat, 'web')
            ->withSession([
                'error' => 'Data yang sama baru saja dikirim. Silakan tunggu 8 detik sebelum mengirim ulang.',
                'cooldown_seconds' => 8,
            ])
            ->get(route('dashboard'));

        $userDash->assertOk();
        $userDash->assertSee('js/form-guard.js', false);
        $userDash->assertSee('showCooldownToast(8)', false);

        $adminDash = $this->actingAs($admin, 'admin')->get(route('admin.dashboard'));

        $adminDash->assertOk();
        $adminDash->assertSee('js/form-guard.js', false);

        $edukasiCreate = $this->actingAs($admin, 'admin')
            ->withSession([
                'error' => 'Data yang sama baru saja dikirim. Silakan tunggu 8 detik sebelum mengirim ulang.',
                'cooldown_seconds' => 8,
            ])
            ->get(route('edukasi.create'));

        $edukasiCreate->assertOk();
        $edukasiCreate->assertSee('js/form-guard.js', false);
        $edukasiCreate->assertSee('data-cooldown-seconds="8"', false);
        $edukasiCreate->assertSee('data-cooldown-text', false);
        $edukasiCreate->assertSee('Silakan tunggu 8 detik');
    }

    private function createMasyarakat(
        string $email = 'budi@ecolearn.test',
        string $nama = 'Budi Santoso'
    ): Masyarakat {
        return Masyarakat::create([
            'nama_lengkap' => $nama,
            'email' => $email,
            'password_hash' => Hash::make('password123'),
            'status' => 'aktif',
        ]);
    }

    private function createAdmin(): Admin
    {
        return Admin::create([
            'nama_admin' => 'Administrator',
            'email' => 'admin@ecolearn.test',
            'password_hash' => Hash::make('admin123'),
            'status' => 'aktif',
        ]);
    }
}
