<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookReview;
use App\Models\Borrowing;
use App\Models\BorrowingDetail;
use App\Models\Category;
use App\Models\FavoriteBook;
use App\Models\GuestbookVisit;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardFeatureTest extends TestCase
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
        Schema::connection('sqlite')->create('categories', function (Blueprint $table) {
            $table->id('id_category');
            $table->string('nama_category');
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });
        Schema::connection('sqlite')->create('books', function (Blueprint $table) {
            $table->id('id_book');
            $table->unsignedBigInteger('id_category');
            $table->string('judul');
            $table->string('penulis');
            $table->string('penerbit')->nullable();
            $table->unsignedSmallInteger('tahun_terbit')->nullable();
            $table->string('isbn')->nullable();
            $table->unsignedInteger('stok')->default(0);
            $table->string('book_type')->default('fisik');
            $table->string('cover_path')->nullable();
            $table->text('deskripsi')->nullable();
            $table->text('digital_read_url')->nullable();
            $table->text('digital_pdf_url')->nullable();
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
        Schema::connection('sqlite')->create('book_reviews', function (Blueprint $table) {
            $table->id('id_review');
            $table->unsignedBigInteger('id_book');
            $table->unsignedBigInteger('id_user');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('komentar')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->timestamps();
        });
    }

    public function test_admin_dashboard_summaries_and_recent_visits_use_database_records(): void
    {
        $admin = $this->createUser('admin@example.test', 'Admin', 'admin');
        $member = $this->createUser('member@example.test', 'Pengunjung Dashboard', 'member');
        $category = Category::create(['nama_category' => 'Sains']);
        $book = $this->createBook($category);
        $this->createBorrowing($member, $book, today()->addDays(5), null, 'dipinjam', 1);
        $this->createBorrowing($member, $book, today()->subDays(2), today()->subDay(), 'dikembalikan', 1);
        GuestbookVisit::create(['id_user' => $member->id_user, 'visited_at' => now()]);
        BookReview::create(['id_book' => $book->id_book, 'id_user' => $member->id_user, 'rating' => 4, 'komentar' => 'Bermanfaat']);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Total Buku')
            ->assertSee('Total Kategori')
            ->assertSee('Total Pengguna')
            ->assertSee('Total Peminjaman')
            ->assertSee('Total Pengembalian')
            ->assertSee('Sedang Dipinjam')
            ->assertSee('Rp1.000')
            ->assertSee('Kunjungan Buku Tamu')
            ->assertSee('Pengunjung Dashboard')
            ->assertSee('4,0 / 5');

        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Data Pengguna')
            ->assertSee('Kelola mahasiswa');
        $this->get(route('admin.fines.index'))
            ->assertOk()
            ->assertSee('Rp1.000');
        $this->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Total pengembalian')
            ->assertSee('Rating dan komentar');
    }

    public function test_user_dashboard_counts_own_borrowed_books_favorites_visits_and_fines(): void
    {
        $member = $this->createUser('member-dashboard@example.test', 'Pengguna Dashboard', 'member');
        $other = $this->createUser('other-dashboard@example.test', 'Pengguna Lain', 'member');
        $category = Category::create(['nama_category' => 'Sains']);
        $book = $this->createBook($category);
        $active = $this->createBorrowing($member, $book, today()->addDays(5), null, 'dipinjam', 1);
        $this->createBorrowing($member, $book, today()->subDays(2), today()->subDay(), 'dikembalikan', 2);
        $this->createBorrowing($other, $book, today()->addDays(5), null, 'dipinjam', 9);
        FavoriteBook::create(['id_user' => $member->id_user, 'id_book' => $book->id_book]);
        GuestbookVisit::create(['id_user' => $member->id_user, 'visited_at' => now()]);

        $this->actingAs($member)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Buku pernah dipinjam')
            ->assertSee('>3</div>', false)
            ->assertSee('Sedang dipinjam')
            ->assertSee('>1</div>', false)
            ->assertSee('Sudah dikembalikan')
            ->assertSee('>2</div>', false)
            ->assertSee('Kunjungan Buku Tamu')
            ->assertSee('Rp1.000')
            ->assertSee($book->judul)
            ->assertDontSee('9 item');

        $this->assertSame($member->id_user, $active->id_user);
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

    private function createBook(Category $category): Book
    {
        return Book::create([
            'id_category' => $category->id_category,
            'judul' => 'Buku Dashboard',
            'penulis' => 'Penulis Uji',
            'penerbit' => 'Penerbit Uji',
            'tahun_terbit' => 2024,
            'stok' => 4,
            'book_type' => 'fisik',
        ]);
    }

    private function createBorrowing(
        User $user,
        Book $book,
        mixed $dueDate,
        mixed $returnedAt,
        string $status,
        int $quantity,
    ): Borrowing {
        $borrowing = Borrowing::create([
            'id_user' => $user->id_user,
            'tanggal_pinjam' => today()->subDays(10),
            'tanggal_kembali' => $dueDate,
            'returned_at' => $returnedAt,
            'status' => $status,
        ]);
        BorrowingDetail::create([
            'id_borrowing' => $borrowing->id_borrowing,
            'id_book' => $book->id_book,
            'jumlah' => $quantity,
            'status' => $status,
        ]);

        return $borrowing;
    }
}
