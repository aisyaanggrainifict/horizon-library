<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RegistrationTest extends TestCase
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
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('mahasiswa', function (Blueprint $table) {
            $table->id('id_mahasiswa');
            $table->unsignedBigInteger('id_user')->unique();
            $table->string('NIM')->unique();
            $table->string('nama');
            $table->string('prodi');
            $table->string('angkatan');
            $table->string('status');
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('dosen', function (Blueprint $table) {
            $table->id('id_dosen');
            $table->unsignedBigInteger('id_user')->unique();
            $table->string('NIDN')->unique();
            $table->string('nama');
            $table->string('prodi');
            $table->string('status');
            $table->timestamps();
        });
    }

    public function test_student_can_register_with_campus_email_then_log_in(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Daftar')
            ->assertSee('Mahasiswa')
            ->assertSee('Dosen');

        $this->post(route('register.store'), [
            'nama' => 'Aisya Anggraini',
            'email' => 'Aisya.Anggraini@KRW.Horizon.ac.id',
            'role' => 'mahasiswa',
            'prodi' => 'Sistem Informasi',
            'NIM' => '4112755201240991',
            'angkatan' => '2024',
            'password' => 'StudentSecure123',
            'password_confirmation' => 'StudentSecure123',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $user = User::where('email', 'aisya.anggraini@krw.horizon.ac.id')->firstOrFail();
        $this->assertSame('member', $user->role);
        $this->assertTrue(Hash::check('StudentSecure123', $user->password));
        $this->assertSame('4112755201240991', $user->mahasiswa->NIM);
        $this->assertSame('2024', $user->mahasiswa->angkatan);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'StudentSecure123',
        ])->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_lecturer_can_register_and_admin_role_or_non_campus_email_is_rejected(): void
    {
        $this->post(route('register.store'), [
            'nama' => 'Dr. Andi Pratama',
            'email' => 'andi.pratama@krw.horizon.ac.id',
            'role' => 'dosen',
            'prodi' => 'Teknik Informatika',
            'NIDN' => '9988776655',
            'password' => 'LecturerSecure123',
            'password_confirmation' => 'LecturerSecure123',
        ])->assertRedirect(route('login'));

        $user = User::where('email', 'andi.pratama@krw.horizon.ac.id')->firstOrFail();
        $this->assertSame('dosen', $user->role);
        $this->assertSame('9988776655', $user->dosen->NIDN);
        $this->assertTrue(Hash::check('LecturerSecure123', $user->password));

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'LecturerSecure123',
        ])->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'));

        $this->post(route('register.store'), [
            'nama' => 'Admin Palsu',
            'email' => 'admin@krw.horizon.ac.id',
            'role' => 'admin',
            'prodi' => 'Administrasi',
            'NIDN' => '1234567890',
            'password' => 'NotAdmin123',
            'password_confirmation' => 'NotAdmin123',
        ])->assertSessionHasErrors('role');

        $this->post(route('register.store'), [
            'nama' => 'Email Luar',
            'email' => 'user@example.com',
            'role' => 'mahasiswa',
            'prodi' => 'Sistem Informasi',
            'NIM' => '411275520124098',
            'angkatan' => '2024',
            'password' => 'SecurePassword123',
            'password_confirmation' => 'SecurePassword123',
        ])->assertSessionHasErrors('email');

        $this->assertSame(1, User::count());
        $this->assertSame(0, DB::table('mahasiswa')->count());
    }
}
