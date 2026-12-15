<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MahasiswaDirectoryTest extends TestCase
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
    }

    public function test_admin_can_search_directory_by_linked_user_name_and_nim(): void
    {
        $adminId = DB::table('users')->insertGetId([
            'nama' => 'Admin Uji',
            'email' => 'admin@example.test',
            'password' => 'password',
            'role' => 'admin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->actingAs(\App\Models\User::findOrFail($adminId));

        $this->createStudent('Alya Akun', 'alya@example.test', 'Alya Anggraini', '2024010100001001');
        $this->createStudent('Bima Akun', 'bima@example.test', 'Bima Pratama', '2024010100001002');

        $this->get(route('mahasiswa.index', ['q' => 'Alya Akun']))
            ->assertOk()
            ->assertSee('Alya Anggraini')
            ->assertSee('2024010100001001')
            ->assertDontSee('2024010100001002');

        $this->get(route('mahasiswa.index', ['q' => '2024010100001002']))
            ->assertOk()
            ->assertSee('Bima Pratama')
            ->assertSee('2024010100001002')
            ->assertDontSee('2024010100001001');
    }

    private function createStudent(string $userName, string $email, string $studentName, string $nim): void
    {
        $userId = DB::table('users')->insertGetId([
            'nama' => $userName,
            'email' => $email,
            'password' => 'password',
            'role' => 'member',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('mahasiswa')->insert([
            'id_user' => $userId,
            'NIM' => $nim,
            'nama' => $studentName,
            'prodi' => 'Sistem Informasi',
            'angkatan' => '2024',
            'status' => 'Aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}