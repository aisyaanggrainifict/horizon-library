<?php

namespace Tests\Feature;

use Database\Seeders\StandardizeCampusEmailsSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StandardizeCampusEmailsSeederTest extends TestCase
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
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('mahasiswa', function (Blueprint $table) {
            $table->id('id_mahasiswa');
            $table->unsignedBigInteger('id_user');
            $table->string('nama');
        });

        Schema::connection('sqlite')->create('dosen', function (Blueprint $table) {
            $table->id('id_dosen');
            $table->unsignedBigInteger('id_user');
            $table->string('nama');
        });
    }

    public function test_seeder_updates_linked_emails_uniquely_without_changing_passwords_or_unrelated_users(): void
    {
        $studentId = $this->createUser('Aisya Anggraini', 'old-student@example.test', 'student-hash');
        DB::table('mahasiswa')->insert(['id_user' => $studentId, 'nama' => 'Aisya Anggraini']);
        $lecturerId = $this->createUser('Dr. Andi Pratama, M.Kom.', 'old-lecturer@example.test', 'lecturer-hash');
        DB::table('dosen')->insert(['id_user' => $lecturerId, 'nama' => 'Dr. Andi Pratama, M.Kom.']);
        $collisionId = $this->createUser('Unrelated User', 'aisya.anggraini.fict@krw.horizon.ac.id', 'unrelated-hash');

        (new StandardizeCampusEmailsSeeder)->run();
        (new StandardizeCampusEmailsSeeder)->run();

        $this->assertSame('aisya.anggraini.fict2@krw.horizon.ac.id', DB::table('users')->where('id_user', $studentId)->value('email'));
        $this->assertSame('andi.pratama@krw.horizon.ac.id', DB::table('users')->where('id_user', $lecturerId)->value('email'));
        $this->assertSame('aisya.anggraini.fict@krw.horizon.ac.id', DB::table('users')->where('id_user', $collisionId)->value('email'));
        $this->assertSame('student-hash', DB::table('users')->where('id_user', $studentId)->value('password'));
        $this->assertSame('lecturer-hash', DB::table('users')->where('id_user', $lecturerId)->value('password'));
        $this->assertSame(3, DB::table('users')->distinct('email')->count('email'));
    }

    private function createUser(string $name, string $email, string $password): int
    {
        return DB::table('users')->insertGetId([
            'nama' => $name,
            'email' => $email,
            'password' => $password,
        ]);
    }
}
