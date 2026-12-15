<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class BookController extends Controller
{
    public function index(): JsonResponse
    {
        $books = Book::with('category:id_category,nama_category')
            ->latest('id_book')
            ->paginate(12)
            ->through(fn (Book $book): array => $this->bookData($book));

        return response()->json($books);
    }

    public function show(Book $book): JsonResponse
    {
        $book->load('category:id_category,nama_category');

        return response()->json(['data' => $this->bookData($book)]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = $this->bookValidator($request);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $book = Book::create($validator->validated());

        return response()->json(['data' => $book], 201);
    }

    public function update(Request $request, Book $book): JsonResponse
    {
        $validator = $this->bookValidator($request, $book);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $book->update($validator->validated());

        return response()->json(['data' => $book->fresh()], 200);
    }

    public function destroy(Book $book): Response
    {
        $book->delete();

        return response()->noContent();
    }

    private function bookValidator(Request $request, ?Book $book = null): ValidatorContract
    {
        $isbnRule = Rule::unique('books', 'isbn');
        if ($book !== null) {
            $isbnRule->ignore($book->id_book, 'id_book');
        }

        return Validator::make($request->all(), [
            'id_category' => ['required', 'integer', 'exists:categories,id_category'],
            'judul' => ['required', 'string', 'max:255'],
            'penulis' => ['required', 'string', 'max:255'],
            'penerbit' => ['nullable', 'string', 'max:255'],
            'tahun_terbit' => ['nullable', 'integer', 'min:1', 'max:'.(now()->year + 1)],
            'isbn' => ['nullable', 'string', 'max:20', $isbnRule],
            'stok' => ['required', 'integer', 'min:0'],
            'book_type' => ['required', Rule::in(['fisik', 'digital'])],
            'cover_path' => ['nullable', 'string', 'max:2048'],
            'deskripsi' => ['nullable', 'string', 'max:10000'],
            'digital_read_url' => ['nullable', 'string', 'max:2048'],
            'digital_pdf_url' => ['nullable', 'string', 'max:2048'],
        ]);
    }

    private function validationError(ValidatorContract $validator): JsonResponse
    {
        return response()->json([
            'message' => 'The given data was invalid.',
            'errors' => $validator->errors(),
        ], 422);
    }

    private function bookData(Book $book): array
    {
        return [
            'id_book' => $book->id_book,
            'judul' => $book->judul,
            'penulis' => $book->penulis,
            'kategori' => $book->category?->nama_category,
            'stok' => $book->stok,
        ];
    }
}