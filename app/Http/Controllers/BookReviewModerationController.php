<?php

namespace App\Http\Controllers;

use App\Models\BookReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BookReviewModerationController extends Controller
{
    public function index(): View
    {
        $reviews = BookReview::with(['book', 'user'])->latest()->paginate(25);

        return view('admin.reviews.index', compact('reviews'));
    }

    public function toggleVisibility(BookReview $review): RedirectResponse
    {
        $review->is_hidden = ! $review->is_hidden;
        $review->save();

        return back()->with('success', $review->is_hidden
            ? 'Komentar disembunyikan dari katalog.'
            : 'Komentar ditampilkan kembali pada katalog.');
    }
}
