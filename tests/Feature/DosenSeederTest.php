<?php

namespace Tests\Feature;

use Database\Seeders\DosenSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DosenSeederTest extends TestCase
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

    public function test_seeder_creates_ten_idempotent_demo_lecturers_without_overwriting_existing_record(): void
    {
        (new UserSeeder)->run();
        $existingPassword = DB::table('users')
            ->where('email', 'mahasiswa.horizon.fict@krw.horizon.ac.id')
            ->value('password');
        (new UserSeeder)->run();
        $this->assertSame(
            $existingPassword,
            DB::table('users')->where('email', 'mahasiswa.horizon.fict@krw.horizon.ac.id')->value('password'),
        );
        $demoAdminPasswordHash = DB::table('users')
            ->where('email', 'admin@krw.horizon.ac.id')
            ->value('password');
        $this->assertNotSame('password', $demoAdminPasswordHash);
        $this->assertTrue(password_verify('password', $demoAdminPasswordHash));

        (new DosenSeeder)->run();
        (new DosenSeeder)->run();

        $this->assertSame(11, DB::table('dosen')->count());
        $this->assertSame(11, DB::table('dosen')->distinct('NIDN')->count('NIDN'));
        $this->assertSame(13, DB::table('users')->count());
        $this->assertSame(10, DB::table('users')->where('email', 'like', '%@krw.horizon.ac.id')->where('id_user', '>', 3)->count());
        $this->assertSame('Dosen Horizon', DB::table('dosen')->where('NIDN', '0012345678')->value('nama'));
        $this->assertSame('Teknik Informatika', DB::table('dosen')->where('NIDN', '0012345678')->value('prodi'));
        $this->assertSame('Dr. Andi Pratama, M.Kom.', DB::table('dosen')->where('NIDN', 'DEMO-DOSEN-001')->value('nama'));
        $this->assertSame('Teknik Informatika · Rekayasa Perangkat Lunak', DB::table('dosen')->where('NIDN', 'DEMO-DOSEN-001')->value('prodi'));
        $this->assertSame(10, DB::table('dosen')->where('NIDN', 'like', 'DEMO-DOSEN-%')->count());
    }
}
