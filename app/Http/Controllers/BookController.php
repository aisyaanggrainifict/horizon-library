<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Models\FavoriteBook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    public function index()
    {
        $query = Book::with('category')->latest('id_book');

        if (request()->boolean('favorites') && auth()->user()->role !== 'admin') {
            $query->whereIn('id_book', FavoriteBook::where('id_user', auth()->id())->select('id_book'));
        }

        if (request()->filled('q')) {
            $search = request('q');
            $query->where(function ($builder) use ($search): void {
                $builder->where('judul', 'like', "%{$search}%")
                    ->orWhere('penulis', 'like', "%{$search}%")
                    ->orWhere('penerbit', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%")
                    ->orWhereHas('category', function ($categoryQuery) use ($search): void {
                        $categoryQuery->where('nama_category', 'like', "%{$search}%");
                    });
            });
        }

        if (request()->filled('category')) {
            $query->where('id_category', request('category'));
        }

        if (in_array(request('type'), ['fisik', 'digital'], true)) {
            $query->where('book_type', request('type'));
        }

        $books = $query->paginate(12)->withQueryString();
        $categories = Category::orderBy('nama_category')->get();

        return view('books.index', compact('books', 'categories'));
    }

    public function manage()
    {
        $books = Book::with('category')->latest('id_book')->paginate(15);

        return view('books.manage', compact('books'));
    }

    public function create()
    {
        $categories = Category::all();

        return view('books.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_category' => 'required|exists:categories,id_category',
            'judul' => 'required|string|max:255',
            'penulis' => 'required|string|max:255',
            'penerbit' => 'nullable|string|max:255',
            'tahun_terbit' => 'nullable|integer|min:1|max:'.(now()->year + 1),
            'isbn' => 'nullable|string|max:20',
            'stok' => 'required|integer|min:0',
            'book_type' => 'required|in:fisik,digital',
            'cover_path' => 'nullable|string|max:2048',
            'deskripsi' => 'nullable|string|max:10000',
            'digital_read_url' => ['nullable', 'string', 'max:2048', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! $this->isValidDigitalReadUrl($value)) {
                    $fail('URL baca harus menggunakan HTTPS atau path dokumen contoh yang didukung.');
                }
            }],
            'digital_pdf_url' => 'nullable|url:https|max:2048',
            'digital_pdf' => 'nullable|file|mimes:pdf|max:20480',
        ]);

        if ($data['book_type'] === 'digital') {
            $data['stok'] = 0;
        }

        if ($request->hasFile('digital_pdf')) {
            $pdfPath = $request->file('digital_pdf')->store('books', 'local');
            if (! $pdfPath) {
                return back()->withErrors(['digital_pdf' => 'PDF buku gagal disimpan.'])->withInput();
            }

            $data['digital_pdf_url'] = $pdfPath;
        }
        unset($data['digital_pdf']);

        Book::create($data);

        return redirect()->route('books.index')
            ->with('success', 'Buku berhasil ditambahkan.');
    }

    public function show(Book $book)
    {
        $book->load(['category', 'borrowingDetails.borrowing']);
        $isFavorite = auth()->user()->role !== 'admin'
            && FavoriteBook::where('id_user', auth()->id())
                ->where('id_book', $book->id_book)
                ->exists();
        $visibleReviews = $book->reviews()->where('is_hidden', false)->with('user')->latest()->get();
        $averageRating = round((float) $visibleReviews->avg('rating'), 1);
        $reviewCount = $visibleReviews->count();

        return view('books.show', compact('book', 'isFavorite', 'visibleReviews', 'averageRating', 'reviewCount'));
    }

    public function reviews(Book $book)
    {
        $myReview = $book->reviews()->where('id_user', auth()->id())->first();
        $reviews = $book->reviews()
            ->where('is_hidden', false)
            ->with('user')
            ->latest()
            ->get();
        $averageRating = round((float) $reviews->avg('rating'), 1);

        return view('books.reviews', compact('book', 'myReview', 'reviews', 'averageRating'));
    }

    public function storeReview(Request $request, Book $book)
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'komentar' => ['nullable', 'string', 'max:1000'],
        ]);

        $book->reviews()->updateOrCreate(
            ['id_user' => auth()->id()],
            [
                'id_book' => $book->id_book,
                'rating' => $validated['rating'],
                'komentar' => trim((string) ($validated['komentar'] ?? '')) ?: null,
            ]
        );

        return redirect()->route('books.show', $book)
            ->with('success', 'Ulasan buku berhasil disimpan.');
    }

    public function read(Book $book)
    {
        $uploadedPdfPath = $book->uploadedPdfPath();
        $hasExternalPdf = is_string($book->digital_pdf_url)
            && filter_var($book->digital_pdf_url, FILTER_VALIDATE_URL) !== false
            && parse_url($book->digital_pdf_url, PHP_URL_SCHEME) === 'https';
        $isLocalDocument = $book->digital_read_url
            && preg_match('#^/digital-books/[a-z0-9-]+\.html$#D', $book->digital_read_url) === 1;
        $localDocumentExists = $isLocalDocument
            && is_file(public_path(ltrim($book->digital_read_url, '/')));
        $isExternalReadUrl = is_string($book->digital_read_url)
            && filter_var($book->digital_read_url, FILTER_VALIDATE_URL) !== false
            && parse_url($book->digital_read_url, PHP_URL_SCHEME) === 'https';

        $learningGuide = $uploadedPdfPath === null
            && ! $hasExternalPdf
            && ! $localDocumentExists
            && ! $isExternalReadUrl
                ? $book->readingGuideKey()
                : null;
        $uploadedPdfUrl = $uploadedPdfPath !== null ? route('books.content', $book) : null;

        return view('books.read', compact(
            'book',
            'isLocalDocument',
            'localDocumentExists',
            'isExternalReadUrl',
            'uploadedPdfPath',
            'uploadedPdfUrl',
            'learningGuide',
        ));
    }

    public function content(Book $book)
    {
        $path = $book->uploadedPdfPath();
        abort_if($path === null, 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.basename($path).'"',
        ]);
    }

    public function edit(Book $book)
    {
        $categories = Category::all();

        return view('books.edit', compact('book', 'categories'));
    }

    public function update(Request $request, Book $book)
    {
        $data = $request->validate([
            'id_category' => 'required|exists:categories,id_category',
            'judul' => 'required|string|max:255',
            'penulis' => 'required|string|max:255',
            'penerbit' => 'nullable|string|max:255',
            'tahun_terbit' => 'nullable|integer|min:1|max:'.(now()->year + 1),
            'isbn' => 'nullable|string|max:20',
            'stok' => 'required|integer|min:0',
            'book_type' => 'required|in:fisik,digital',
            'cover_path' => 'nullable|string|max:2048',
            'deskripsi' => 'nullable|string|max:10000',
            'digital_read_url' => ['nullable', 'string', 'max:2048', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! $this->isValidDigitalReadUrl($value)) {
                    $fail('URL baca harus menggunakan HTTPS atau path dokumen contoh yang didukung.');
                }
            }],
            'digital_pdf_url' => 'nullable|url:https|max:2048',
            'digital_pdf' => 'nullable|file|mimes:pdf|max:20480',
        ]);

        if ($data['book_type'] === 'digital') {
            $data['stok'] = 0;
        }

        $oldPdfPath = $book->uploadedPdfPath();
        if ($request->hasFile('digital_pdf')) {
            $pdfPath = $request->file('digital_pdf')->store('books', 'local');
            if (! $pdfPath) {
                return back()->withErrors(['digital_pdf' => 'PDF buku gagal disimpan.'])->withInput();
            }

            $data['digital_pdf_url'] = $pdfPath;
        } elseif (($data['digital_pdf_url'] ?? null) === null && $oldPdfPath !== null) {
            $data['digital_pdf_url'] = $oldPdfPath;
        }
        unset($data['digital_pdf']);

        $book->update($data);

        if ($oldPdfPath !== null && $oldPdfPath !== ($data['digital_pdf_url'] ?? null)) {
            Storage::disk('local')->delete($oldPdfPath);
        }

        return redirect()->route('books.index')
            ->with('success', 'Buku berhasil diperbarui.');
    }

    public function destroy(Book $book)
    {
        if ($book->borrowingDetails()->exists()) {
            return redirect()->route('books.index')
                ->with('error', 'Buku tidak dapat dihapus karena tercatat dalam peminjaman.');
        }

        $book->delete();

        return redirect()->route('books.index')
            ->with('success', 'Buku berhasil dihapus.');
    }

    private function isValidDigitalReadUrl(mixed $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        if (is_string($value) && preg_match('#^/digital-books/[a-z0-9-]+\.html$#D', $value) === 1) {
            return true;
        }

        return is_string($value)
            && filter_var($value, FILTER_VALIDATE_URL) !== false
            && parse_url($value, PHP_URL_SCHEME) === 'https';
    }
}
