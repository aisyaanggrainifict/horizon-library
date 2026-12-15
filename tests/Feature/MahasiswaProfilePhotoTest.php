<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MahasiswaProfilePhotoTest extends TestCase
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
            $table->string('profile_photo_path')->nullable();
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

    public function test_admin_can_see_student_photo_in_list_and_detail(): void
    {
        $admin = User::create([
            'nama' => 'Admin Prodi',
            'email' => 'admin@horizon.ac.id',
            'password' => 'hashed-password',
            'role' => 'admin',
        ]);

        $studentUser = User::create([
            'nama' => 'Ayu Permata',
            'email' => 'ayu.permata@horizon.ac.id',
            'password' => 'hashed-password',
            'role' => 'member',
        ]);

        $studentId = DB::table('mahasiswa')->insertGetId([
            'id_user' => $studentUser->id_user,
            'NIM' => '2024010100001001',
            'nama' => 'Ayu Permata',
            'prodi' => 'Teknik Informatika',
            'angkatan' => '2024',
            'status' => 'Aktif',
        ]);

        $this->actingAs($admin);

        $this->get(route('mahasiswa.index'))
            ->assertOk()
            ->assertSee('images/student-avatars/mahasiswa_');

        $this->get(route('mahasiswa.show', $studentId))
            ->assertOk()
            ->assertSee('images/student-avatars/mahasiswa_');
    }
}
