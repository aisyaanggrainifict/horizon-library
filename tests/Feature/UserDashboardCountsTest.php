<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserDashboardCountsTest extends TestCase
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
        });

        Schema::connection('sqlite')->create('guestbook_visits', function (Blueprint $table) {
            $table->id('id_visit');
            $table->unsignedBigInteger('id_user');
            $table->timestamp('visited_at');
            $table->timestamps();
        });

        $user = User::create([
            'nama' => 'Aisya Anggraini',
            'email' => 'aisya.anggraini.fict@krw.horizon.ac.id',
            'password' => 'password',
            'role' => 'member',
        ]);
        $this->actingAs($user);

        foreach ([
            ['judul' => 'Dasar-Dasar Pemrograman', 'penulis' => 'Penulis 1', 'stok' => 5],
            ['judul' => 'Belajar Database PostgreSQL', 'penulis' => 'Penulis 2', 'stok' => 3],
        ] as $book) {
            DB::table('books')->insert($book + [
                'book_type' => 'fisik',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function test_dashboard_shows_database_transaction_favorite_and_guestbook_counts(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 5)->startOfDay());
        $userId = auth()->id();
        $bookIds = DB::table('books')->orderBy('id_book')->pluck('id_book');
        $loans = [
            ['tanggal_pinjam' => '2026-10-01', 'tanggal_kembali' => '2026-10-08', 'returned_at' => '2026-10-08', 'status' => 'dikembalikan', 'book_id' => $bookIds[0]],
            ['tanggal_pinjam' => '2026-10-10', 'tanggal_kembali' => '2026-10-17', 'returned_at' => '2026-10-17', 'status' => 'dikembalikan', 'book_id' => $bookIds[1]],
            ['tanggal_pinjam' => '2026-10-28', 'tanggal_kembali' => '2026-11-04', 'returned_at' => null, 'status' => 'dipinjam', 'book_id' => $bookIds[0]],
        ];

        foreach ($loans as $loan) {
            $borrowingId = DB::table('borrowings')->insertGetId([
                'id_user' => $userId,
                'tanggal_pinjam' => $loan['tanggal_pinjam'],
                'tanggal_kembali' => $loan['tanggal_kembali'],
                'returned_at' => $loan['returned_at'],
                'status' => $loan['status'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('borrowing_details')->insert([
                'id_borrowing' => $borrowingId,
                'id_book' => $loan['book_id'],
                'jumlah' => 1,
                'status' => $loan['status'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('book_favorites')->insert([
            ['id_user' => $userId, 'id_book' => $bookIds[0], 'created_at' => now(), 'updated_at' => now()],
            ['id_user' => $userId, 'id_book' => $bookIds[1], 'created_at' => now(), 'updated_at' => now()],
        ]);
        foreach (range(1, 2) as $visit) {
            DB::table('guestbook_visits')->insert([
                'id_user' => $userId,
                'visited_at' => now()->subDays($visit),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Total peminjaman')
            ->assertSee('Peminjaman aktif')
            ->assertSee('Transaksi dikembalikan')
            ->assertSee('Buku favorit')
            ->assertSee('Kunjungan Buku Tamu')
            ->assertSee('<span>Total peminjaman</span><strong>3</strong>', false)
            ->assertSee('<span>Peminjaman aktif</span><strong>1</strong>', false)
            ->assertSee('<span>Transaksi dikembalikan</span><strong>2</strong>', false)
            ->assertSee('<div class="stat-number">2</div>', false);
    }
}
