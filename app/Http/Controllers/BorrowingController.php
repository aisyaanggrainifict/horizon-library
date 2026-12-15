<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Borrowing;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BorrowingController extends Controller
{
    public function index()
    {
        if (auth()->user()->role !== 'admin') {
            return redirect()->route('user.borrowings');
        }

        $query = Borrowing::with(['user', 'details.book']);

        $borrowings = $query->latest('id_borrowing')->paginate(12);

        return view('borrowings.index', compact('borrowings'));
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, [
                'id_borrowing',
                'id_user',
                'tanggal_pinjam',
                'tanggal_kembali',
                'returned_at',
                'status',
                'created_at',
                'updated_at',
            ], ',', '"', '');

            Borrowing::query()
                ->select([
                    'id_borrowing',
                    'id_user',
                    'tanggal_pinjam',
                    'tanggal_kembali',
                    'returned_at',
                    'status',
                    'created_at',
                    'updated_at',
                ])
                ->orderBy('id_borrowing')
                ->chunkById(1000, function ($borrowings) use ($output): void {
                    foreach ($borrowings as $borrowing) {
                        $values = [
                            $borrowing->id_borrowing,
                            $borrowing->id_user,
                            $borrowing->tanggal_pinjam?->format('Y-m-d'),
                            $borrowing->tanggal_kembali?->format('Y-m-d'),
                            $borrowing->returned_at?->format('Y-m-d'),
                            $borrowing->status,
                            $borrowing->created_at?->format('Y-m-d H:i:s'),
                            $borrowing->updated_at?->format('Y-m-d H:i:s'),
                        ];

                        fputcsv($output, array_map(
                            fn ($value) => is_string($value) && preg_match('/^[=+\-@\t\r]/', $value)
                                ? "'".$value
                                : $value,
                            $values,
                        ), ',', '"', '');
                    }
                }, 'id_borrowing');

            fclose($output);
        }, 'borrowings_'.now()->format('Ymd_His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf()
    {
        $borrowings = Borrowing::with(['user', 'details.book'])
            ->orderBy('id_borrowing')
            ->get();

        return Pdf::loadView('borrowings.pdf', compact('borrowings'))
            ->setPaper('a4', 'landscape')
            ->download('borrowings_'.now()->format('Ymd_His').'.pdf');
    }

    public function returns()
    {
        $query = Borrowing::with(['user', 'details.book']);

        if (auth()->user()->role !== 'admin') {
            $query->where('id_user', auth()->id());
        }

        $borrowings = $query->latest('id_borrowing')->paginate(12);

        return view('borrowings.returns', compact('borrowings'));
    }

    public function create()
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        $books = Book::where('book_type', 'fisik')
            ->where('stok', '>', 0)
            ->get();
        $users = User::orderBy('nama')->get(['id_user', 'nama', 'email']);

        return view('borrowings.create', compact('books', 'users'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_user' => 'required|exists:users,id_user',
            'id_book' => ['required', Rule::exists('books', 'id_book')->where('book_type', 'fisik')],
            'jumlah' => 'required|integer|min:1',
        ]);

        $book = Book::where('book_type', 'fisik')->findOrFail($data['id_book']);

        if ($book->stok < $data['jumlah']) {
            return back()->with('error', 'Stok buku tidak mencukupi.');
        }

        DB::transaction(function () use ($book, $data): void {
            $borrowing = Borrowing::create([
                'id_user' => $data['id_user'],
                'tanggal_pinjam' => now()->toDateString(),
                'tanggal_kembali' => now()->addDays(7)->toDateString(),
                'status' => 'dipinjam',
            ]);

            $borrowing->details()->create([
                'id_book' => $data['id_book'],
                'jumlah' => $data['jumlah'],
                'status' => 'dipinjam',
            ]);

            $book->decrement('stok', $data['jumlah']);
        });

        return redirect()->route('borrowings.index')
            ->with('success', 'Peminjaman berhasil dibuat.');
    }

    public function borrowAsUser(Book $book)
    {
        abort_if(auth()->user()->role === 'admin', 403, 'Aksi ini hanya tersedia untuk akun pengguna.');

        $borrowingId = DB::transaction(function () use ($book): ?int {
            $lockedBook = Book::query()
                ->where('book_type', 'fisik')
                ->lockForUpdate()
                ->find($book->id_book);

            if (! $lockedBook || $lockedBook->stok < 1) {
                return null;
            }

            $borrowing = Borrowing::create([
                'id_user' => auth()->id(),
                'tanggal_pinjam' => today(),
                'tanggal_kembali' => today()->addDays(7),
                'status' => 'dipinjam',
            ]);

            $borrowing->details()->create([
                'id_book' => $lockedBook->id_book,
                'jumlah' => 1,
                'status' => 'dipinjam',
            ]);

            $lockedBook->decrement('stok');

            return $borrowing->id_borrowing;
        });

        if (! $borrowingId) {
            return back()->with('error', 'Buku fisik tidak tersedia untuk dipinjam.');
        }

        return redirect()->route('borrowings.show', $borrowingId)
            ->with('success', 'Peminjaman berhasil dibuat. Batas pengembalian tujuh hari dari tanggal pinjam.');
    }

    public function returnAsUser(Borrowing $borrowing)
    {
        abort_if(auth()->user()->role === 'admin', 403, 'Aksi ini hanya tersedia untuk akun pengguna.');
        abort_unless((int) $borrowing->id_user === (int) auth()->id(), 403, 'Anda tidak memiliki akses ke transaksi ini.');

        $returned = DB::transaction(function () use ($borrowing): bool {
            $lockedBorrowing = Borrowing::with('details')
                ->lockForUpdate()
                ->findOrFail($borrowing->id_borrowing);

            if ((int) $lockedBorrowing->id_user !== (int) auth()->id()) {
                abort(403, 'Anda tidak memiliki akses ke transaksi ini.');
            }

            if ($lockedBorrowing->returned_at !== null || $lockedBorrowing->status === 'dikembalikan') {
                return false;
            }

            foreach ($lockedBorrowing->details as $detail) {
                if ($detail->status !== 'dikembalikan') {
                    $detail->book()->increment('stok', $detail->jumlah);
                    $detail->update(['status' => 'dikembalikan']);
                }
            }

            $lockedBorrowing->update([
                'status' => 'dikembalikan',
                'returned_at' => today(),
            ]);

            return true;
        });

        if (! $returned) {
            return back()->with('error', 'Transaksi ini sudah dikembalikan sebelumnya.');
        }

        return back()->with('success', 'Buku berhasil dikembalikan. Denda keterlambatan dihitung otomatis.');
    }

    public function show(Borrowing $borrowing)
    {
        if (auth()->user()->role !== 'admin' && $borrowing->id_user !== auth()->id()) {
            abort(403, 'Anda tidak memiliki akses ke data peminjaman ini.');
        }

        $borrowing->load(['user', 'details.book']);

        return view('borrowings.show', compact('borrowing'));
    }

    public function edit(Borrowing $borrowing)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return view('borrowings.edit', compact('borrowing'));
    }

    public function update(Request $request, Borrowing $borrowing)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        $data = $request->validate([
            'status' => 'required|in:dipinjam,dikembalikan,terlambat',
        ]);

        if ($borrowing->returned_at !== null && $data['status'] !== 'dikembalikan') {
            return back()->with('error', 'Transaksi yang sudah dikembalikan tidak dapat dibuka kembali.');
        }

        DB::transaction(function () use ($borrowing, $data): void {
            $lockedBorrowing = Borrowing::with('details')
                ->lockForUpdate()
                ->findOrFail($borrowing->id_borrowing);

            if ($lockedBorrowing->returned_at !== null && $data['status'] !== 'dikembalikan') {
                return;
            }

            if ($data['status'] === 'dikembalikan') {
                foreach ($lockedBorrowing->details as $detail) {
                    if ($detail->status !== 'dikembalikan') {
                        $detail->book()->increment('stok', $detail->jumlah);
                        $detail->update(['status' => 'dikembalikan']);
                    }
                }

                $lockedBorrowing->update([
                    'status' => 'dikembalikan',
                    'returned_at' => $lockedBorrowing->returned_at ?? today(),
                ]);
            } else {
                $lockedBorrowing->update([
                    'status' => $data['status'],
                    'returned_at' => null,
                ]);
            }
        });

        return redirect()->route('borrowings.index')
            ->with('success', $data['status'] === 'dikembalikan'
                ? 'Buku berhasil dikembalikan. Denda keterlambatan dihitung otomatis.'
                : 'Status peminjaman berhasil diperbarui.');
    }

    public function destroy(Borrowing $borrowing)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        $borrowing->delete();

        return redirect()->route('borrowings.index')
            ->with('success', 'Peminjaman berhasil dihapus.');
    }
}