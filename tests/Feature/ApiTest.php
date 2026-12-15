<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ApiTest extends TestCase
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
            $table->unsignedBigInteger('id_category')->nullable();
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
    }

    public function test_health_endpoint_returns_json_status(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertExactJson(['status' => 'ok']);
    }

    public function test_book_list_returns_paginated_public_book_data_without_changing_web_route(): void
    {
        $categoryId = DB::table('categories')->insertGetId([
            'nama_category' => 'Teknologi',
            'deskripsi' => 'Buku teknologi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $bookId = $this->createBook($categoryId, [
            'judul' => 'Belajar API',
            'penulis' => 'Penulis Uji',
            'penerbit' => 'Penerbit Uji',
            'tahun_terbit' => 2025,
            'isbn' => '9781234567890',
            'stok' => 4,
            'book_type' => 'digital',
            'digital_pdf_url' => 'books/internal-document.pdf',
        ]);

        $this->getJson('/api/books')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id_book', $bookId)
            ->assertJsonPath('data.0.judul', 'Belajar API')
            ->assertJsonPath('data.0.penulis', 'Penulis Uji')
            ->assertJsonPath('data.0.kategori', 'Teknologi')
            ->assertJsonPath('data.0.stok', 4)
            ->assertJsonMissingPath('data.0.digital_pdf_url')
            ->assertJsonMissingPath('data.0.digital_read_url')
            ->assertJsonMissingPath('data.0.isbn');

        $this->get(route('books.index'))->assertRedirect(route('login'));
    }

    public function test_book_detail_returns_json_and_unknown_book_is_not_found(): void
    {
        $categoryId = DB::table('categories')->insertGetId([
            'nama_category' => 'Referensi',
            'deskripsi' => 'Buku referensi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $bookId = $this->createBook($categoryId, [
            'judul' => 'Detail API',
            'penulis' => 'Penulis Uji',
            'stok' => 2,
            'book_type' => 'fisik',
        ]);

        $this->getJson("/api/books/{$bookId}")
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'id_book' => $bookId,
                    'judul' => 'Detail API',
                    'penulis' => 'Penulis Uji',
                    'kategori' => 'Referensi',
                    'stok' => 2,
                ],
            ]);

        $this->getJson('/api/books/99999')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    public function test_book_can_be_created_updated_and_deleted_without_authentication(): void
    {
        $categoryId = $this->createCategory('Teknologi');
        $bookData = [
            'id_category' => $categoryId,
            'judul' => 'Buku API Baru',
            'penulis' => 'Penulis Uji',
            'penerbit' => 'Penerbit Uji',
            'tahun_terbit' => 2025,
            'isbn' => '9781234567891',
            'stok' => 3,
            'book_type' => 'fisik',
            'deskripsi' => 'Buku untuk pengujian API',
        ];

        $this->post('/api/books', $bookData)
            ->assertCreated()
            ->assertJsonPath('data.judul', 'Buku API Baru')
            ->assertJsonPath('data.penulis', 'Penulis Uji')
            ->assertJsonPath('data.id_category', $categoryId);

        $bookId = DB::table('books')->where('isbn', $bookData['isbn'])->value('id_book');

        $this->put("/api/books/{$bookId}", array_merge($bookData, [
            'judul' => 'Buku API Diperbarui',
            'stok' => 7,
        ]))
            ->assertOk()
            ->assertJsonPath('data.judul', 'Buku API Diperbarui')
            ->assertJsonPath('data.stok', 7);

        $this->delete("/api/books/{$bookId}")->assertNoContent();
        $this->assertDatabaseMissing('books', ['id_book' => $bookId]);
    }

    public function test_book_create_and_update_validation_errors_are_json(): void
    {
        $this->post('/api/books', [
            'judul' => '',
            'stok' => -1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['id_category', 'judul', 'penulis', 'stok', 'book_type']);

        $categoryId = $this->createCategory('Referensi');
        $bookId = $this->createBook($categoryId, [
            'judul' => 'Buku Validasi',
            'penulis' => 'Penulis Uji',
            'stok' => 1,
            'book_type' => 'fisik',
        ]);

        $this->put("/api/books/{$bookId}", [
            'id_category' => $categoryId,
            'judul' => 'Buku Validasi',
            'penulis' => 'Penulis Uji',
            'stok' => -1,
            'book_type' => 'jenis-tidak-valid',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['stok', 'book_type']);
    }

    public function test_unknown_book_cannot_be_updated_or_deleted(): void
    {
        $this->put('/api/books/99999', [])->assertNotFound();
        $this->delete('/api/books/99999')->assertNotFound();
    }

    private function createCategory(string $name): int
    {
        return DB::table('categories')->insertGetId([
            'nama_category' => $name,
            'deskripsi' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createBook(?int $categoryId, array $attributes): int
    {
        return DB::table('books')->insertGetId($attributes + [
            'id_category' => $categoryId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
