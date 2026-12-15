<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookReview;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\GuestbookVisit;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminPortalController extends Controller
{
    public function users(): View
    {
        return view('admin.users.index', [
            'memberCount' => User::whereIn('role', ['member', 'mahasiswa'])->count(),
            'lecturerCount' => User::where('role', 'dosen')->count(),
        ]);
    }

    public function fines(): View
    {
        $borrowings = Borrowing::with(['user', 'details.book'])
            ->latest('id_borrowing')
            ->get()
            ->filter(fn (Borrowing $borrowing) => $borrowing->fineAmount() > 0)
            ->values();

        return view('admin.fines.index', [
            'borrowings' => $borrowings,
            'fineTotal' => $borrowings->sum(fn (Borrowing $borrowing) => $borrowing->fineAmount()),
        ]);
    }

    public function reports(): View
    {
        $borrowings = Borrowing::all();
        $stats = [
            'books' => Schema::hasTable('books') ? Book::count() : 0,
            'categories' => Schema::hasTable('categories') ? Category::count() : 0,
            'users' => User::where('role', '!=', 'admin')->count(),
            'borrowings' => $borrowings->count(),
            'returns' => $borrowings->filter(fn (Borrowing $borrowing) => $borrowing->displayStatus() === 'dikembalikan')->count(),
            'active' => $borrowings->filter(fn (Borrowing $borrowing) => $borrowing->displayStatus() !== 'dikembalikan')->count(),
            'fines' => $borrowings->sum(fn (Borrowing $borrowing) => $borrowing->fineAmount()),
            'visits' => Schema::hasTable('guestbook_visits') ? GuestbookVisit::count() : 0,
            'reviews' => Schema::hasTable('book_reviews') ? BookReview::count() : 0,
        ];

        return view('admin.reports.index', compact('stats'));
    }
}
