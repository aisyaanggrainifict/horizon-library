<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookReview;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\BookSeeder;
use Database\Seeders\CategorySeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookCatalogTest extends TestCase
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
            $table->string('isbn', 20)->nullable();
            $table->unsignedInteger('stok')->default(0);
            $table->string('book_type')->default('fisik');
            $table->string('cover_path')->nullable();
            $table->text('deskripsi')->nullable();
            $table->text('digital_read_url')->nullable();
            $table->text('digital_pdf_url')->nullable();
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('users', function (Blueprint $table) {
            $table->id('id_user');
            $table->string('nama');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('mahasiswa');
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

        Schema::connection('sqlite')->create('book_reviews', function (Blueprint $table) {
            $table->id('id_review');
            $table->unsignedBigInteger('id_book');
            $table->unsignedBigInteger('id_user');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('komentar')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->timestamps();
            $table->unique(['id_book', 'id_user']);
        });

        $this->actingAs(User::create([
            'nama' => 'Admin Uji',
            'email' => 'admin-test@example.test',
            'password' => 'password',
            'role' => 'admin',
        ]));
    }

    public function test_catalog_filters_by_physical_and_digital_type(): void
    {
        $category = Category::create(['nama_category' => 'Teknologi']);
        $physical = $this->createBook($category, 'Buku Fisik', 'fisik');
        $digital = $this->createBook($category, 'Buku Digital', 'digital', [
            'digital_read_url' => 'https://example.org/book',
        ]);

        $this->get(route('books.index', ['type' => 'digital']))
            ->assertOk()
            ->assertSee($digital->judul)
            ->assertDontSee($physical->judul);
    }

    public function test_catalog_search_matches_category_name(): void
    {
        $category = Category::create(['nama_category' => 'Matematika']);
        $book = $this->createBook($category, 'Pengantar Statistika', 'fisik');

        $this->get(route('books.index', ['q' => 'Matematika']))
            ->assertOk()
            ->assertSee($book->judul);
    }

    public function test_catalog_displays_database_stock_for_physical_books_and_digital_label_for_ebooks(): void
    {
        $category = Category::create(['nama_category' => 'Teknologi']);
        $physical = $this->createBook($category, 'Buku dengan stok tersedia', 'fisik', ['stok' => 7]);
        $digital = $this->createBook($category, 'E-book tanpa stok fisik', 'digital', [
            'stok' => 0,
            'digital_read_url' => 'https://example.org/read',
        ]);

        $this->get(route('books.index'))
            ->assertOk()
            ->assertSee($physical->judul)
            ->assertSee('Stok 7')
            ->assertSee($digital->judul)
            ->assertSee('Digital')
            ->assertDontSee('Stok 0');
    }

    public function test_users_can_open_readable_digital_books_directly_from_the_catalog(): void
    {
        $category = Category::create(['nama_category' => 'Teknologi']);
        $book = $this->createBook($category, 'Buku Digital untuk Dibaca', 'digital', [
            'digital_read_url' => 'https://example.org/read',
        ]);
        $user = User::create([
            'nama' => 'Pengguna Uji',
            'email' => 'reader@example.test',
            'password' => 'password',
            'role' => 'member',
        ]);
        $this->actingAs($user);

        $this->get(route('books.index'))
            ->assertOk()
            ->assertSee('Baca Buku')
            ->assertSee(route('books.read', $book), false);

        $this->get(route('books.read', $book))
            ->assertOk()
            ->assertSee('Buka Buku Digital')
            ->assertSee('https://example.org/read');
    }

    public function test_aisya_sample_physical_books_have_original_reading_guides_without_changing_borrowing(): void
    {
        $category = Category::create(['nama_category' => 'Materi Belajar']);
        $guides = [
            'Dasar-Dasar Pemrograman' => ['dasar-dasar-pemrograman', 'Berpikir komputasional'],
            'Belajar Database PostgreSQL' => ['belajar-database-postgresql', 'Model relasional'],
            'Pengantar Pendidikan' => ['pengantar-pendidikan', 'Makna dan tujuan pendidikan'],
        ];
        $books = [];

        foreach ($guides as $title => [$guide, $firstSection]) {
            $books[$title] = $this->createBook($category, $title, 'fisik', ['stok' => 3]);
            $this->assertSame($guide, $books[$title]->readingGuideKey());
            $this->assertTrue($books[$title]->hasReadableBookContent());
        }

        $user = User::create([
            'nama' => 'Aisya Anggraini',
            'email' => 'aisya-guides@example.test',
            'password' => 'password',
            'role' => 'member',
        ]);
        $this->actingAs($user);

        $catalog = $this->get(route('books.index'))->assertOk();
        foreach ($books as $book) {
            $catalog->assertSee($book->judul)
                ->assertSee(route('books.read', $book), false);
        }
        $catalog->assertSee('Baca Buku')
            ->assertSee('Panduan baca tersedia');

        foreach ($guides as $title => [$guide, $firstSection]) {
            $book = $books[$title];
            $this->get(route('books.show', $book))
                ->assertOk()
                ->assertSee('Baca Buku');
            $this->get(route('books.read', $book))
                ->assertOk()
                ->assertSee('Materi belajar orisinal')
                ->assertSee($firstSection);
        }

        $this->assertSame([3, 3, 3], array_map(fn (Book $book) => $book->fresh()->stok, array_values($books)));
    }

    public function test_admin_can_attach_a_pdf_to_a_physical_book_for_users_to_read(): void
    {
        Storage::fake('local');
        $category = Category::create(['nama_category' => 'Teknologi']);
        $book = $this->createBook($category, 'Buku Fisik dengan Naskah Resmi', 'fisik', ['stok' => 3]);
        $user = User::create([
            'nama' => 'Aisya Anggraini',
            'email' => 'aisya-reader@example.test',
            'password' => 'password',
            'role' => 'member',
        ]);
        $attributes = [
            'id_category' => $category->id_category,
            'judul' => $book->judul,
            'penulis' => $book->penulis,
            'stok' => 3,
            'book_type' => 'fisik',
        ];

        $this->actingAs($user);
        $this->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('Pinjam Buku');

        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        $this->put(route('books.update', $book), [
            ...$attributes,
            'digital_pdf' => UploadedFile::fake()
                ->createWithContent('buku.pdf', '%PDF-1.4 sample book')
                ->mimeType('application/pdf'),
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('books.index'));

        $book->refresh();
        $this->assertSame(3, $book->stok);
        $this->assertTrue($book->hasReadableBookContent());
        Storage::disk('local')->assertExists($book->digital_pdf_url);
        $this->assertSame('%PDF-1.4 sample book', Storage::disk('local')->get($book->digital_pdf_url));

        $this->actingAs($user)
            ->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('Baca Buku');

        $this->get(route('books.read', $book))
            ->assertOk()
            ->assertSee(route('books.content', $book), false);

        $this->get(route('books.content', $book))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="'.basename($book->digital_pdf_url).'"');
    }

    public function test_every_user_catalog_book_has_a_read_page_when_no_book_file_or_source_exists(): void
    {
        $category = Category::create(['nama_category' => 'Referensi Umum']);
        $physicalBook = $this->createBook($category, 'Buku Referensi Fisik', 'fisik', ['stok' => 2]);
        $digitalBook = $this->createBook($category, 'Buku Digital Belum Ada File', 'digital');
        $user = User::create([
            'nama' => 'Aisya Anggraini',
            'email' => 'aisya-reader-all@example.test',
            'password' => 'password',
            'role' => 'member',
        ]);
        $this->actingAs($user);

        $catalog = $this->get(route('books.index'))->assertOk()
            ->assertSee('Data Buku')
            ->assertSee('Baca Buku')
            ->assertSee(route('books.read', $physicalBook), false)
            ->assertSee(route('books.read', $digitalBook), false);

        foreach ([$physicalBook, $digitalBook] as $book) {
            $this->get(route('books.show', $book))
                ->assertOk()
                ->assertSee('Baca Buku');
            $this->get(route('books.read', $book))
                ->assertOk()
                ->assertSee($book->judul)
                ->assertSee('Bacaan pendamping orisinal')
                ->assertSee('Membaca secara aktif')
                ->assertSee('Latihan dan refleksi');
        }

        $this->assertSame(2, $physicalBook->fresh()->stok);
        $this->assertSame(0, $digitalBook->fresh()->stok);
        $this->assertNotEmpty($catalog->getContent());
    }

    public function test_reader_exposes_pdf_download_only_when_a_pdf_is_available(): void
    {
        $category = Category::create(['nama_category' => 'Teknologi']);
        $pdfBook = $this->createBook($category, 'Buku dengan PDF', 'digital', [
            'digital_read_url' => 'https://example.org/book',
            'digital_pdf_url' => 'https://example.org/book.pdf',
        ]);
        $onlineBook = $this->createBook($category, 'Buku daring saja', 'digital', [
            'digital_read_url' => 'https://example.org/online-book',
        ]);

        $this->get(route('books.read', $pdfBook))
            ->assertOk()
            ->assertSee('Unduh PDF')
            ->assertSee('https://example.org/book.pdf');

        $this->get(route('books.read', $onlineBook))
            ->assertOk()
            ->assertSee('Buka Buku Digital')
            ->assertDontSee('Unduh PDF');
    }

    public function test_missing_local_digital_document_shows_an_original_reading_guide_not_fabricated_book_text(): void
    {
        $category = Category::create(['nama_category' => 'Skripsi & Tugas Akhir']);
        $sample = $this->createBook($category, 'Contoh Dokumen: Sistem Informasi Perpustakaan Kampus', 'digital', [
            'penulis' => 'Contoh Fiktif · Program Studi Teknologi Informasi',
            'tahun_terbit' => 2026,
            'deskripsi' => 'CONTOH DOKUMEN FIKTIF, bukan skripsi asli.',
            'digital_read_url' => '/digital-books/contoh-skripsi-sistem-perpustakaan.html',
        ]);

        $this->get(route('books.read', $sample))
            ->assertOk()
            ->assertSee('Bacaan pendamping orisinal')
            ->assertSee('bukan transkripsi atau ringkasan')
            ->assertDontSee('Etika dan batasan');
    }

    public function test_book_seeder_adds_examples_without_overwriting_existing_records(): void
    {
        (new CategorySeeder)->run();
        $technology = Category::where('nama_category', 'Teknologi')->firstOrFail();
        $existing = $this->createBook($technology, 'Koleksi aktual', 'fisik', [
            'penulis' => 'Penulis katalog',
            'isbn' => '9780132350884',
            'stok' => 2,
        ]);
        $existingEdition = $this->createBook($technology, 'The Pragmatic Programmer: Your Journey to Mastery', 'fisik', [
            'penulis' => 'David Thomas, Andrew Hunt',
            'isbn' => '9780000000002',
            'stok' => 1,
        ]);
        $existingSimulated = $this->createBook($technology, 'Nineteen Eighty-Four', 'fisik', [
            'penulis' => 'George Orwell',
            'isbn' => '9780451524935',
            'stok' => 0,
            'deskripsi' => 'Novel distopia karya George Orwell; katalog ini menggunakan edisi Signet Classics. Stok fisik belum diverifikasi.',
        ]);

        (new BookSeeder)->run();
        $this->assertSame(5, $existingSimulated->fresh()->stok);
        $this->assertStringContainsString('stok awal 5 eksemplar', $existingSimulated->fresh()->deskripsi);
        $existingSimulated->update(['stok' => 2]);
        (new BookSeeder)->run();

        $this->assertSame('Koleksi aktual', $existing->fresh()->judul);
        $this->assertSame(2, $existing->fresh()->stok);
        $this->assertSame(1, $existingEdition->fresh()->stok);
        $this->assertSame(1, Book::where('judul', $existingEdition->judul)->count());
        $this->assertSame(2, $existingSimulated->fresh()->stok);
        $this->assertSame(1, Book::where('judul', $existingSimulated->judul)->count());
        $this->assertSame(1, Book::where('judul', 'Think Python: How to Think Like a Computer Scientist')->count());
        $simulated = Book::where('judul', 'Factfulness: Ten Reasons We’re Wrong About the World—and Why Things Are Better Than You Think')->firstOrFail();
        $this->assertSame(5, $simulated->stok);
        $this->assertStringContainsString('stok awal 5 eksemplar', $simulated->deskripsi);
        $this->assertGreaterThanOrEqual(30, Book::count());
        $this->assertTrue(Category::where('nama_category', 'Skripsi & Tugas Akhir')->exists());
        $this->assertTrue(Category::where('nama_category', 'Magang & PKL')->exists());
    }

    public function test_borrowing_and_return_update_physical_stock_once(): void
    {
        $category = Category::create(['nama_category' => 'Teknologi']);
        $book = $this->createBook($category, 'Buku Stok', 'fisik', ['stok' => 5]);
        $user = User::create([
            'nama' => 'Mahasiswa Uji',
            'email' => 'stock-test@example.org',
            'password' => 'password',
            'role' => 'mahasiswa',
        ]);

        $this->post(route('borrowings.store'), [
            'id_user' => $user->id_user,
            'id_book' => $book->id_book,
            'jumlah' => 2,
        ])->assertRedirect(route('borrowings.index'));

        $this->assertSame(3, $book->fresh()->stok);
        $borrowing = Borrowing::firstOrFail();

        $this->put(route('borrowings.update', $borrowing), ['status' => 'dikembalikan'])
            ->assertRedirect(route('borrowings.index'));
        $this->assertSame(5, $book->fresh()->stok);

        $this->put(route('borrowings.update', $borrowing), ['status' => 'dikembalikan'])
            ->assertRedirect(route('borrowings.index'));
        $this->assertSame(5, $book->fresh()->stok);
    }

    public function test_user_book_detail_has_working_favorite_and_physical_borrow_actions(): void
    {
        $category = Category::create(['nama_category' => 'Teknologi']);
        $book = $this->createBook($category, 'Buku untuk Dipinjam', 'fisik', ['stok' => 1]);
        $user = User::create([
            'nama' => 'Mahasiswa Uji',
            'email' => 'member-book@example.test',
            'password' => 'password',
            'role' => 'member',
        ]);
        $this->actingAs($user);

        $this->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('Pinjam Buku')
            ->assertSee('Tambah ke Favorit')
            ->assertDontSee('Edit Buku');

        $this->post(route('books.favorite', $book))
            ->assertSessionHas('success', 'Buku ditambahkan ke favorit.');
        $this->get(route('books.show', $book))
            ->assertSee('Hapus dari Favorit');
        $this->post(route('books.favorite', $book))
            ->assertSessionHas('success', 'Buku dihapus dari favorit.');

        $this->post(route('books.borrow', $book))->assertRedirect();
        $this->assertSame(0, $book->fresh()->stok);
        $this->get(route('books.show', $book))
            ->assertSee('Stok buku sedang tidak tersedia.');
    }

    public function test_book_reviews_persist_update_average_and_can_be_hidden_by_admin(): void
    {
        $category = Category::create(['nama_category' => 'Teknologi']);
        $book = $this->createBook($category, 'Buku dengan Ulasan', 'fisik');
        $user = User::create([
            'nama' => 'Pembaca Uji',
            'email' => 'reviewer@example.test',
            'password' => 'password',
            'role' => 'member',
        ]);

        $this->actingAs($user)->post(route('books.reviews.store', $book), [
            'rating' => 4,
            'komentar' => 'Ulasan pertama',
        ])->assertRedirect(route('books.show', $book));

        $this->post(route('books.reviews.store', $book), [
            'rating' => 2,
            'komentar' => 'Ulasan diperbarui',
        ])->assertRedirect(route('books.show', $book));

        $review = BookReview::firstOrFail();
        $this->assertSame(2, $review->rating);
        $this->assertSame('Ulasan diperbarui', $review->komentar);
        $this->assertSame(1, BookReview::count());

        $this->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('2,0 / 5')
            ->assertSee('Ulasan diperbarui')
            ->assertDontSee('Edit Buku')
            ->assertDontSee('Hapus Buku');

        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee('Ulasan diperbarui');

        $this->patch(route('admin.reviews.visibility', $review))
            ->assertSessionHas('success');
        $this->assertTrue($review->fresh()->is_hidden);

        $this->actingAs($user)
            ->get(route('books.show', $book))
            ->assertDontSee('Ulasan diperbarui')
            ->assertSee('0,0 / 5');
    }

    public function test_admin_book_listing_is_read_only_while_management_remains_available(): void
    {
        $category = Category::create(['nama_category' => 'Teknologi']);
        $book = $this->createBook($category, 'Koleksi Pengelolaan', 'fisik');

        $this->get(route('books.index'))
            ->assertOk()
            ->assertSee($book->judul)
            ->assertDontSee('Edit Buku')
            ->assertDontSee('Hapus Buku')
            ->assertDontSee('Tambah Buku');

        $this->get(route('books.manage'))
            ->assertOk()
            ->assertSee('Tambah Buku')
            ->assertSee('Edit')
            ->assertSee('Hapus');
    }

    public function test_digital_books_do_not_use_or_enter_physical_stock_flow(): void
    {
        $category = Category::create(['nama_category' => 'Teknologi']);
        $user = User::create([
            'nama' => 'Mahasiswa Uji',
            'email' => 'digital-stock-test@example.org',
            'password' => 'password',
            'role' => 'mahasiswa',
        ]);
        $digital = $this->createBook($category, 'E-book Uji', 'digital', [
            'stok' => 0,
            'digital_read_url' => 'https://example.org/read',
        ]);

        $this->get(route('borrowings.create'))
            ->assertOk()
            ->assertDontSee($digital->judul);

        $this->post(route('borrowings.store'), [
            'id_user' => $user->id_user,
            'id_book' => $digital->id_book,
            'jumlah' => 1,
        ])->assertSessionHasErrors('id_book');

        $this->assertSame(0, $digital->fresh()->stok);
        $this->assertSame(0, Borrowing::count());
    }

    public function test_digital_book_create_and_update_always_store_zero_physical_stock(): void
    {
        $category = Category::create(['nama_category' => 'Teknologi']);
        $attributes = [
            'id_category' => $category->id_category,
            'judul' => 'E-book tanpa stok fisik',
            'penulis' => 'Penulis Uji',
            'stok' => 12,
            'book_type' => 'digital',
            'digital_read_url' => 'https://example.org/read',
        ];

        $this->post(route('books.store'), $attributes)
            ->assertRedirect(route('books.index'));

        $book = Book::where('judul', $attributes['judul'])->firstOrFail();
        $this->assertSame(0, $book->stok);

        $this->put(route('books.update', $book), [...$attributes, 'stok' => 9])
            ->assertRedirect(route('books.index'));

        $this->assertSame(0, $book->fresh()->stok);
    }

    private function createBook(Category $category, string $title, string $type, array $attributes = []): Book
    {
        return Book::create(array_merge([
            'id_category' => $category->id_category,
            'judul' => $title,
            'penulis' => 'Penulis Contoh',
            'penerbit' => null,
            'tahun_terbit' => null,
            'isbn' => null,
            'stok' => 0,
            'book_type' => $type,
            'cover_path' => null,
            'deskripsi' => null,
        ], $attributes));
    }
}
