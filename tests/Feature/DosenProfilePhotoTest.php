<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DosenProfilePhotoTest extends TestCase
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
            $table->string('role')->default('dosen');
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('dosen', function (Blueprint $table) {
            $table->id('id_dosen');
            $table->unsignedBigInteger('id_user');
            $table->string('NIDN')->unique();
            $table->string('nama');
            $table->string('prodi');
            $table->string('status');
            $table->timestamps();
        });
    }

    public function test_lecturer_photos_match_demo_names_and_are_consistent_on_list_and_detail(): void
    {
        $lecturers = [
            ['Andi', 'DEMO-DOSEN-001', 'dosen_01_pria.jpg'],
            ['Siti', 'DEMO-DOSEN-002', 'dosen_02_hijab_krem.jpg'],
            ['Budi', 'DEMO-DOSEN-003', 'dosen_03_pria_kacamata.jpg'],
            ['Rina', 'DEMO-DOSEN-004', 'dosen_04_perempuan.jpg'],
            ['Dedi', 'DEMO-DOSEN-005', 'dosen_05_pria.jpg'],
            ['Aisyah', 'DEMO-DOSEN-006', 'dosen_06_hijab_marun.jpg'],
            ['Agus', 'DEMO-DOSEN-007', 'dosen_03_pria_kacamata.jpg'],
            ['Maya', 'DEMO-DOSEN-008', 'dosen_04_perempuan.jpg'],
            ['Fajar', 'DEMO-DOSEN-009', 'dosen_03_pria_kacamata.jpg'],
            ['Dewi', 'DEMO-DOSEN-010', 'dosen_02_hijab_krem.jpg'],
        ];
        $lecturerIds = [];

        foreach ($lecturers as [$name, $nidn]) {
            $userId = DB::table('users')->insertGetId([
                'nama' => $name,
                'email' => strtolower($name).'@krw.horizon.ac.id',
                'password' => 'hashed-password',
                'role' => 'dosen',
            ]);

            $lecturerIds[$nidn] = DB::table('dosen')->insertGetId([
                'id_user' => $userId,
                'NIDN' => $nidn,
                'nama' => $name,
                'prodi' => 'Teknik Informatika',
                'status' => 'Aktif',
            ]);
        }

        $adminId = DB::table('users')->insertGetId([
            'nama' => 'Admin',
            'email' => 'admin@krw.horizon.ac.id',
            'password' => 'hashed-password',
            'role' => 'admin',
        ]);

        $this->actingAs(User::findOrFail($adminId));

        $list = $this->get(route('dosen.index'))->assertOk();
        foreach ($lecturers as [, $nidn, $photo]) {
            $list->assertSee('images/dosen/'.$photo);
        }
        $list->assertSee('aria-label="Lihat profil Andi"', false);

        foreach ($lecturers as [$name, $nidn, $photo]) {
            $this->get(route('dosen.show', $lecturerIds[$nidn]))
                ->assertOk()
                ->assertSee($name)
                ->assertSee('images/dosen/'.$photo);
        }
    }
}
