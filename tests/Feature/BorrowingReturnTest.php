<?php

namespace Tests\Feature;

use App\Models\Borrowing;
use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BorrowingReturnTest extends TestCase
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

        $this->actingAs(User::create([
            'nama' => 'Admin Uji',
            'email' => 'admin@example.test',
            'password' => 'password',
            'role' => 'admin',
        ]));
    }

    public function test_return_page_shows_overdue_status_and_automatic_fine(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 23)->startOfDay());
        $borrowing = $this->createBorrowing('2026-10-16', '2026-10-20');

        $this->get(route('returns.index'))
            ->assertOk()
            ->assertSee('Pengembalian Buku')
            ->assertSee('Terlambat')
            ->assertSee('Rp3.000');

        $this->assertSame('terlambat', $borrowing->displayStatus());
        $this->assertSame(3, $borrowing->lateDays());
        $this->assertSame(3000, $borrowing->fineAmount());
    }

    public function test_admin_can_export_all_borrowing_columns_as_excel_compatible_csv(): void
    {
        $borrowing = $this->createBorrowing('2026-10-16', '2026-10-20');
        $borrowing->update([
            'returned_at' => '2026-10-21',
            'status' => 'dikembalikan',
        ]);

        $response = $this->get(route('borrowings.export'))
            ->assertOk()
            ->assertDownload();

        $csv = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString(
            "id_borrowing,id_user,tanggal_pinjam,tanggal_kembali,returned_at,status,created_at,updated_at",
            $csv,
        );
        $this->assertStringContainsString(
            "{$borrowing->id_borrowing},{$borrowing->id_user},2026-10-16,2026-10-20,2026-10-21,dikembalikan,",
            $csv,
        );

        $member = User::create([
            'nama' => 'Pengguna Ekspor',
            'email' => 'export-user@example.test',
            'password' => 'password',
            'role' => 'member',
        ]);

        $this->actingAs($member)
            ->get(route('borrowings.export'))
            ->assertForbidden();
    }

    public function test_admin_can_download_borrowings_as_pdf(): void
    {
        $this->createBorrowing('2026-10-16', '2026-10-20');

        $response = $this->get(route('borrowings.export.pdf'))
            ->assertOk()
            ->assertDownload();

        $this->assertStringStartsWith('%PDF-', $response->getContent());

        $member = User::create([
            'nama' => 'Pengguna PDF',
            'email' => 'pdf-user@example.test',
            'password' => 'password',
            'role' => 'member',
        ]);

        $this->actingAs($member)
            ->get(route('borrowings.export.pdf'))
            ->assertForbidden();
    }

    public function test_borrowings_page_shows_colored_excel_and_pdf_export_buttons(): void
    {
        $this->get(route('borrowings.index'))
            ->assertOk()
            ->assertSee('Export Excel')
            ->assertSee(route('borrowings.export'))
            ->assertSee('button-green')
            ->assertSee('Export PDF')
            ->assertSee(route('borrowings.export.pdf'))
            ->assertSee('button-red');
    }

    public function test_marking_late_loan_returned_records_date_fine_and_restores_stock_once(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 23)->startOfDay());
        $borrowing = $this->createBorrowing('2026-10-16', '2026-10-20');
        $book = DB::table('books')->where('id_book', 1)->first();

        $this->put(route('borrowings.update', $borrowing), ['status' => 'dikembalikan'])
            ->assertRedirect(route('borrowings.index'));

        $borrowing->refresh();
        $this->assertSame('2026-10-23', $borrowing->returned_at->toDateString());
        $this->assertSame('dikembalikan', $borrowing->displayStatus());
        $this->assertSame(3000, $borrowing->fineAmount());
        $this->assertSame(2, (int) DB::table('books')->where('id_book', $book->id_book)->value('stok'));

        $this->put(route('borrowings.update', $borrowing), ['status' => 'dikembalikan'])
            ->assertRedirect(route('borrowings.index'));
        $this->assertSame(2, (int) DB::table('books')->where('id_book', $book->id_book)->value('stok'));
    }

    public function test_user_can_borrow_available_physical_book_and_return_it_once(): void
    {
        $user = User::create([
            'nama' => 'Mahasiswa Uji',
            'email' => 'borrow-user@example.test',
            'password' => 'password',
            'role' => 'member',
        ]);
        $book = Book::create([
            'judul' => 'Buku Pengguna',
            'penulis' => 'Penulis Uji',
            'stok' => 1,
            'book_type' => 'fisik',
        ]);
        $this->actingAs($user);

        $this->post(route('books.borrow', $book))
            ->assertRedirect();
        $borrowing = Borrowing::firstOrFail();
        $this->assertSame(0, $book->fresh()->stok);
        $this->assertSame($user->id_user, $borrowing->id_user);
        $this->assertSame('dipinjam', $borrowing->details()->firstOrFail()->status);

        $this->get(route('returns.index'))
            ->assertOk()
            ->assertSee('Buku Pengguna')
            ->assertSee('Kembalikan Buku');

        $this->post(route('borrowings.return', $borrowing))
            ->assertRedirect()
            ->assertSessionHas('success');
        $borrowing->refresh();
        $this->assertSame('dikembalikan', $borrowing->status);
        $this->assertSame(1, $book->fresh()->stok);

        $this->post(route('borrowings.return', $borrowing))
            ->assertSessionHas('error');
        $this->assertSame(1, $book->fresh()->stok);
    }

    public function test_user_return_page_includes_returned_history_without_return_action(): void
    {
        $user = User::create([
            'nama' => 'Mahasiswa Pengembalian',
            'email' => 'returned-history@example.test',
            'password' => 'password',
            'role' => 'member',
        ]);
        $book = Book::create([
            'judul' => 'Buku Sudah Kembali',
            'penulis' => 'Penulis Uji',
            'stok' => 2,
            'book_type' => 'fisik',
        ]);
        $borrowing = Borrowing::create([
            'id_user' => $user->id_user,
            'tanggal_pinjam' => '2026-10-01',
            'tanggal_kembali' => '2026-10-08',
            'returned_at' => '2026-10-08',
            'status' => 'dikembalikan',
        ]);
        $borrowing->details()->create([
            'id_book' => $book->id_book,
            'jumlah' => 1,
            'status' => 'dikembalikan',
        ]);

        $this->actingAs($user)
            ->get(route('returns.index'))
            ->assertOk()
            ->assertSee('Buku Sudah Kembali')
            ->assertSee('Selesai dikembalikan')
            ->assertDontSee('Kembalikan Buku');
    }

    public function test_user_cannot_return_another_users_borrowing(): void
    {
        $borrowing = $this->createBorrowing('2026-10-16', '2026-10-20');
        $otherUser = User::create([
            'nama' => 'Pengguna Lain',
            'email' => 'other-user@example.test',
            'password' => 'password',
            'role' => 'member',
        ]);

        $this->actingAs($otherUser)
            ->post(route('borrowings.return', $borrowing))
            ->assertForbidden();
    }

    private function createBorrowing(string $borrowDate, string $dueDate): Borrowing
    {
        $userId = DB::table('users')->insertGetId([
            'nama' => 'Mahasiswa Uji',
            'email' => 'student@example.test',
            'password' => 'password',
            'role' => 'member',
        ]);
        $bookId = DB::table('books')->insertGetId([
            'judul' => 'Buku Uji',
            'penulis' => 'Penulis Uji',
            'stok' => 2,
            'book_type' => 'fisik',
        ]);
        $borrowing = Borrowing::create([
            'id_user' => $userId,
            'tanggal_pinjam' => $borrowDate,
            'tanggal_kembali' => $dueDate,
            'status' => 'dipinjam',
        ]);
        $borrowing->details()->create([
            'id_book' => $bookId,
            'jumlah' => 1,
            'status' => 'dipinjam',
        ]);
        DB::table('books')->where('id_book', $bookId)->decrement('stok');

        return $borrowing;
    }
}
