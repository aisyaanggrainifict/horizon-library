<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookReview;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\FavoriteBook;
use App\Models\GuestbookVisit;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        if ($user->role !== 'admin') {
            $hasBorrowingsTable = Schema::hasTable('borrowings');
            $hasBooksTable = Schema::hasTable('books');
            $hasFavoritesTable = Schema::hasTable('book_favorites');
            $borrowings = $hasBorrowingsTable
                ? Borrowing::with(Schema::hasTable('borrowing_details') ? ['details.book'] : [])
                    ->where('id_user', $user->id_user)
                    ->latest('id_borrowing')
                    ->get()
                : collect();
            $activeBorrowings = $borrowings->filter(fn ($borrowing) => $borrowing->displayStatus() !== 'dikembalikan');
            $returnedBorrowings = $borrowings->filter(fn ($borrowing) => $borrowing->displayStatus() === 'dikembalikan');
            $nearestReturn = $activeBorrowings->sortBy(fn ($borrowing) => $borrowing->tanggal_kembali?->timestamp ?? PHP_INT_MAX)->first();
            $fineTotal = $borrowings->sum(fn ($borrowing) => max(0, $borrowing->fineAmount()));
            $booksEverBorrowed = $borrowings->sum(fn ($borrowing) => $borrowing->details->sum('jumlah'));
            $booksCurrentlyBorrowed = $activeBorrowings->sum(fn ($borrowing) => $borrowing->details->sum('jumlah'));
            $booksReturned = $returnedBorrowings->sum(fn ($borrowing) => $borrowing->details->sum('jumlah'));
            $guestbookVisits = Schema::hasTable('guestbook_visits')
                ? GuestbookVisit::where('id_user', $user->id_user)->count()
                : 0;
            $favorites = $hasBooksTable && $hasFavoritesTable
                ? Book::whereIn('id_book', FavoriteBook::where('id_user', $user->id_user)->pluck('id_book'))->get()
                : collect();
            $recentActivities = $borrowings->take(5);

            return view('user-dashboard', [
                'user' => $user,
                'audience' => $user->role === 'dosen' ? 'Dosen' : 'Mahasiswa',
                'borrowings' => $borrowings,
                'activeBorrowings' => $activeBorrowings,
                'returnedBorrowings' => $returnedBorrowings,
                'nearestReturn' => $nearestReturn,
                'fineTotal' => $fineTotal,
                'booksEverBorrowed' => $booksEverBorrowed,
                'booksCurrentlyBorrowed' => $booksCurrentlyBorrowed,
                'booksReturned' => $booksReturned,
                'guestbookVisits' => $guestbookVisits,
                'favorites' => $favorites,
                'recentActivities' => $recentActivities,
            ]);
        }

        $hasBorrowingsTable = Schema::hasTable('borrowings');
        $hasBooksTable = Schema::hasTable('books');
        $hasCategoriesTable = Schema::hasTable('categories');
        $borrowings = $hasBorrowingsTable
            ? Borrowing::with(Schema::hasTable('borrowing_details') ? ['user', 'details.book'] : ['user'])
                ->latest('updated_at')
                ->get()
            : collect();
        $returnedBorrowings = $borrowings->filter(fn ($borrowing) => $borrowing->displayStatus() === 'dikembalikan');
        $activeBorrowings = $borrowings->filter(fn ($borrowing) => $borrowing->displayStatus() !== 'dikembalikan');
        $totalFines = $borrowings->sum(fn ($borrowing) => max(0, $borrowing->fineAmount()));
        $recentVisits = Schema::hasTable('guestbook_visits')
            ? GuestbookVisit::with('user')->latest('visited_at')->limit(6)->get()
            : collect();
        $reviewSummary = Schema::hasTable('book_reviews')
            ? [
                'count' => BookReview::where('is_hidden', false)->count(),
                'average' => round((float) BookReview::where('is_hidden', false)->avg('rating'), 1),
            ]
            : ['count' => 0, 'average' => 0];
        $stats = [
            'books' => $hasBooksTable ? Book::count() : 0,
            'categories' => $hasCategoriesTable ? Category::count() : 0,
            'users' => User::where('role', '!=', 'admin')->count(),
            'borrowings' => $borrowings->count(),
            'returns' => $returnedBorrowings->count(),
            'active' => $activeBorrowings->count(),
            'fines' => $totalFines,
            'visits' => Schema::hasTable('guestbook_visits') ? GuestbookVisit::count() : 0,
        ];

        $recentBooks = $hasBooksTable ? Book::with('category')->latest('id_book')->limit(5)->get() : collect();
        $recentBorrowings = $borrowings->take(5);

        return view('dashboard', compact('stats', 'recentBooks', 'recentBorrowings', 'recentVisits', 'reviewSummary'));
    }
}