<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Mahasiswa;
use App\Models\Pertemuan;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AttendanceMobileFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
        ]);
        DB::purge('sqlite');

        Schema::connection('sqlite')->create('users', function (Blueprint $table) {
            $table->id('id_user');
            $table->string('nama');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('member');
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('mahasiswa', function (Blueprint $table) {
            $table->id('id_mahasiswa');
            $table->unsignedBigInteger('id_user');
            $table->string('NIM')->unique();
            $table->string('nama');
            $table->string('prodi');
            $table->string('angkatan');
            $table->string('status');
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('pertemuan', function (Blueprint $table) {
            $table->id('id_pertemuan');
            $table->unsignedTinyInteger('pertemuan_ke');
            $table->date('tanggal');
            $table->string('session_name')->nullable();
            $table->string('kode_absensi')->nullable()->unique();
            $table->dateTime('waktu_mulai')->nullable();
            $table->dateTime('waktu_selesai')->nullable();
            $table->string('status')->default('inactive');
            $table->text('qr_payload')->nullable();
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('absensi', function (Blueprint $table) {
            $table->id('id_absensi');
            $table->unsignedBigInteger('id_pertemuan');
            $table->unsignedBigInteger('id_mahasiswa');
            $table->date('tanggal_absen');
            $table->time('jam_masuk')->nullable();
            $table->time('jam_keluar')->nullable();
            $table->string('status');
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->unique(['id_pertemuan', 'id_mahasiswa']);
        });
    }

    public function test_linked_student_can_check_in_once_during_an_open_session(): void
    {
        $this->travelTo(now()->setTime(10, 0));
        [$user, $pertemuan] = $this->createStudentAndOpenSession();
        $url = route('attendance.check-in.show', [$pertemuan, $pertemuan->kode_absensi]);

        $this->actingAs($user)
            ->get($url)
            ->assertOk()
            ->assertSee('Konfirmasi Absensi')
            ->assertSee($pertemuan->session_name);

        $this->post(route('attendance.check-in.store', [$pertemuan, $pertemuan->kode_absensi]))
            ->assertRedirect($url)
            ->assertSessionHas('success', 'Kehadiran Anda berhasil dicatat.');

        $this->post(route('attendance.check-in.store', [$pertemuan, $pertemuan->kode_absensi]))
            ->assertRedirect($url)
            ->assertSessionHas('success', 'Kehadiran Anda untuk sesi ini sudah tercatat.');

        $this->assertSame(1, Absensi::count());
        $attendance = Absensi::firstOrFail();
        $this->assertSame('Hadir', $attendance->status);
        $this->assertSame($user->mahasiswa->id_mahasiswa, $attendance->id_mahasiswa);
    }

    public function test_scan_link_requires_login_and_returns_to_the_session_after_login(): void
    {
        [$user, $pertemuan] = $this->createStudentAndOpenSession();
        $url = route('attendance.check-in.show', [$pertemuan, $pertemuan->kode_absensi]);

        $this->get($url)->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect($url);

        $this->get($url)->assertOk()->assertSee('Konfirmasi Kehadiran');
    }

    public function test_unlinked_users_wrong_codes_and_closed_sessions_cannot_check_in(): void
    {
        $this->travelTo(now()->setTime(10, 0));
        [$user, $pertemuan] = $this->createStudentAndOpenSession();
        $wrongCodeUrl = route('attendance.check-in.show', [$pertemuan, 'WRONG123']);

        $this->actingAs($user)->get($wrongCodeUrl)->assertNotFound();

        $unlinkedUser = $this->createUser('unlinked@example.test', 'Pengguna Tanpa Profil', 'member');
        $this->actingAs($unlinkedUser)
            ->get(route('attendance.check-in.show', [$pertemuan, $pertemuan->kode_absensi]))
            ->assertForbidden();

        $closedSession = $this->createSession([
            'kode_absensi' => 'CLOSED12',
            'waktu_mulai' => now()->subHours(2),
            'waktu_selesai' => now()->subHour(),
        ]);
        $closedUrl = route('attendance.check-in.show', [$closedSession, $closedSession->kode_absensi]);

        $this->actingAs($user)
            ->get($closedUrl)
            ->assertOk()
            ->assertSee('Sesi ini belum dimulai atau sudah ditutup.');

        $this->post(route('attendance.check-in.store', [$closedSession, $closedSession->kode_absensi]))
            ->assertRedirect($closedUrl)
            ->assertSessionHas('error');

        $this->assertSame(0, Absensi::count());
    }

    public function test_admin_can_manage_sessions_and_download_only_public_https_qr_codes(): void
    {
        config(['app.url' => 'http://192.168.1.8:8000']);
        $admin = $this->createUser('admin@example.test', 'Admin Absensi', 'admin');

        $this->actingAs($admin)
            ->get(route('admin.attendance.index'))
            ->assertOk()
            ->assertSee('Buat sesi absensi')
            ->assertSee('QR permanen belum tersedia');

        $start = today()->setTime(10, 0);
        $sessionData = [
            'session_name' => 'Sesi Uji',
            'tanggal' => today()->toDateString(),
            'waktu_mulai' => $start->format('Y-m-d\TH:i'),
            'waktu_selesai' => $start->copy()->addHour()->format('Y-m-d\TH:i'),
            'status' => 'active',
        ];

        $this->post(route('admin.attendance.sessions.store'), $sessionData)
            ->assertRedirect(route('admin.attendance.index'))
            ->assertSessionHas('success');

        $pertemuan = Pertemuan::firstOrFail();
        $this->get(route('admin.attendance.sessions.qr', $pertemuan))->assertStatus(503);
        $this->get(route('admin.website.qr'))->assertStatus(503);

        config(['app.url' => 'https://library.example.org']);

        $this->get(route('admin.attendance.sessions.qr.preview', $pertemuan))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertSee('<svg', false);

        $this->get(route('admin.attendance.index'))
            ->assertOk()
            ->assertSee('https://library.example.org/')
            ->assertSee(route('admin.website.qr.preview'));

        $this->get(route('admin.attendance.sessions.show', $pertemuan))
            ->assertOk()
            ->assertSee('Sesi Uji')
            ->assertSee(route('admin.attendance.sessions.qr', $pertemuan));

        $this->get(route('admin.attendance.sessions.qr', $pertemuan))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="absensi-sesi-'.$pertemuan->id_pertemuan.'-qr.svg"')
            ->assertSee('<svg', false);

        $this->get(route('admin.website.qr'))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="horizon-library-website-qr.svg"')
            ->assertSee('<svg', false);
    }

    public function test_local_qr_allows_only_the_configured_wifi_url_and_only_in_local_environment(): void
    {
        $admin = $this->createUser('lan-admin@example.test', 'Admin Wi-Fi', 'admin');
        $pertemuan = $this->createSession();
        $qrUrl = route('admin.attendance.sessions.qr.preview', $pertemuan);

        config([
            'app.env' => 'production',
            'app.url' => 'http://10.60.4.150:8000',
        ]);

        $this->actingAs($admin)
            ->get($qrUrl)
            ->assertStatus(503);

        config(['app.env' => 'local']);

        $this->get($qrUrl)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertSee('<svg', false);

        $this->get(route('admin.website.qr'))
            ->assertOk()
            ->assertSee('<svg', false);

        config(['app.url' => 'http://192.168.1.8:8000']);

        $this->get($qrUrl)->assertStatus(503);
    }

    private function createStudentAndOpenSession(): array
    {
        $user = $this->createUser('mahasiswa@example.test', 'Mahasiswa Uji', 'member');
        Mahasiswa::create([
            'id_user' => $user->id_user,
            'NIM' => '12345678',
            'nama' => 'Mahasiswa Uji',
            'prodi' => 'Teknik Informatika',
            'angkatan' => '2024',
            'status' => 'Aktif',
        ]);

        return [$user, $this->createSession()];
    }

    private function createSession(array $overrides = []): Pertemuan
    {
        $start = now()->subMinutes(15);

        return Pertemuan::create(array_merge([
            'pertemuan_ke' => 1,
            'tanggal' => today()->toDateString(),
            'session_name' => 'Sesi Kuliah',
            'kode_absensi' => 'ABC12345',
            'waktu_mulai' => $start,
            'waktu_selesai' => $start->copy()->addHour(),
            'status' => 'active',
            'qr_payload' => 'horizon-library:1:ABC12345',
        ], $overrides));
    }

    private function createUser(string $email, string $name, string $role): User
    {
        return User::create([
            'nama' => $name,
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => $role,
        ]);
    }
}
