<?php

namespace Tests\Feature;

use Database\Seeders\AisyaLibraryDemoSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AisyaLibraryDemoSeederSafetyTest extends TestCase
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

        Schema::connection('sqlite')->create('books', function (Blueprint $table) {
            $table->id('id_book');
            $table->string('judul');
            $table->string('penulis');
            $table->unsignedInteger('stok')->default(0);
            $table->string('book_type')->default('fisik');
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('borrowings', function (Blueprint $table) {
            $table->id('id_borrowing');
            $table->unsignedBigInteger('id_user');
            $table->date('tanggal_pinjam');
            $table->date('tanggal_kembali');
            $table->date('returned_at')->nullable();
            $table->string('status')->default('dipinjam');
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('borrowing_details', function (Blueprint $table) {
            $table->id('id_detail');
            $table->unsignedBigInteger('id_borrowing');
            $table->unsignedBigInteger('id_book');
            $table->unsignedInteger('jumlah')->default(1);
            $table->string('status')->default('dipinjam');
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('book_favorites', function (Blueprint $table) {
            $table->id('id_favorite');
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_book');
            $table->timestamps();
            $table->unique(['id_user', 'id_book']);
        });

        Schema::connection('sqlite')->create('guestbook_visits', function (Blueprint $table) {
            $table->id('id_visit');
            $table->unsignedBigInteger('id_user');
            $table->timestamp('visited_at');
            $table->timestamps();
        });

        DB::table('users')->insert([
            'id_user' => 41,
            'nama' => 'Aisya Anggraini',
            'email' => 'aisya.anggraini.fict@krw.horizon.ac.id',
            'password' => 'not-used-by-seeder',
            'role' => 'member',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ([
            1 => 'Dasar-Dasar Pemrograman',
            2 => 'Belajar Database PostgreSQL',
            3 => 'Pengantar Pendidikan',
        ] as $id => $title) {
            DB::table('books')->insert([
                'id_book' => $id,
                'judul' => $title,
                'penulis' => 'Penulis '.$id,
                'stok' => [1 => 5, 2 => 3, 3 => 4][$id],
                'book_type' => 'fisik',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach (range(1, 2) as $visit) {
            DB::table('guestbook_visits')->insert([
                'id_user' => 41,
                'visited_at' => now()->subDays($visit),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function test_seeder_only_targets_aisya_and_is_idempotent_without_changing_guestbook_visits(): void
    {
        $visitIdsBefore = DB::table('guestbook_visits')->where('id_user', 41)->orderBy('id_visit')->pluck('id_visit')->all();

        (new AisyaLibraryDemoSeeder())->run();

        $this->assertSame(1, DB::table('users')->count());
        $this->assertSame(41, (int) DB::table('users')->value('id_user'));
        $this->assertSame(3, DB::table('borrowings')->where('id_user', 41)->count());
        $this->assertSame(2, DB::table('borrowings')->where('id_user', 41)->where('status', 'dikembalikan')->count());
        $this->assertSame(1, DB::table('borrowings')->where('id_user', 41)->where('status', 'dipinjam')->count());
        $this->assertSame(3, DB::table('borrowing_details')->count());
        $this->assertSame(3, DB::table('book_favorites')->where('id_user', 41)->count());
        $this->assertSame($visitIdsBefore, DB::table('guestbook_visits')->where('id_user', 41)->orderBy('id_visit')->pluck('id_visit')->all());
        $this->assertSame(5, (int) DB::table('books')->where('id_book', 1)->value('stok'));
        $this->assertSame(3, (int) DB::table('books')->where('id_book', 2)->value('stok'));
        $this->assertSame(3, (int) DB::table('books')->where('id_book', 3)->value('stok'));

        (new AisyaLibraryDemoSeeder())->run();

        $this->assertSame(3, DB::table('borrowings')->where('id_user', 41)->count());
        $this->assertSame(3, DB::table('borrowing_details')->count());
        $this->assertSame(3, DB::table('book_favorites')->where('id_user', 41)->count());
        $this->assertSame($visitIdsBefore, DB::table('guestbook_visits')->where('id_user', 41)->orderBy('id_visit')->pluck('id_visit')->all());
        $this->assertSame(5, (int) DB::table('books')->where('id_book', 1)->value('stok'));
        $this->assertSame(3, (int) DB::table('books')->where('id_book', 2)->value('stok'));
        $this->assertSame(3, (int) DB::table('books')->where('id_book', 3)->value('stok'));
    }
}
