<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Borrowing;
use App\Models\FavoriteBook;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class UserPortalController extends Controller
{
    public function dashboard(): RedirectResponse
    {
        return redirect()->route('dashboard');
    }

    public function borrowings(): View
    {
        $borrowings = Borrowing::with(['details.book'])
            ->where('id_user', Auth::id())
            ->whereNull('returned_at')
            ->where('status', '!=', 'dikembalikan')
            ->latest('id_borrowing')
            ->paginate(12);

        return view('user.borrowings', compact('borrowings'));
    }

    public function transactions(): View
    {
        $borrowings = Borrowing::with(['details.book'])
            ->where('id_user', Auth::id())
            ->latest('id_borrowing')
            ->paginate(12);

        return view('user.transactions', compact('borrowings'));
    }

    public function fines(): View
    {
        $borrowings = Borrowing::with(['details.book'])
            ->where('id_user', Auth::id())
            ->latest('id_borrowing')
            ->get();

        $borrowings = $borrowings->map(function (Borrowing $borrowing): array {
            $amount = max(0, $borrowing->fineAmount());

            return [
                'borrowing' => $borrowing,
                'amount' => $amount,
                'reason' => $amount > 0
                    ? 'Keterlambatan '.($borrowing->lateDays() ?: 1).' hari'
                    : 'Tidak ada keterlambatan',
                'status' => $amount > 0 ? 'Belum dibayar' : 'Lunas',
            ];
        });

        return view('user.fines', compact('borrowings'));
    }

    public function profile(): View
    {
        return view('user.profile', ['user' => Auth::user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id_user.',id_user'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'email.unique' => 'Email sudah digunakan oleh pengguna lain.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WebP.',
        ]);

        $oldPhotoPath = $user->profile_photo_path;
        $newPhotoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('profile-photos', 'public')
            : null;

        if ($request->hasFile('photo') && ! $newPhotoPath) {
            return back()->withErrors(['photo' => 'Foto gagal disimpan. Foto profil sebelumnya tetap digunakan.'])->withInput();
        }

        $updated = $user->update([
            'nama' => $data['nama'],
            'email' => strtolower(trim($data['email'])),
            'profile_photo_path' => $newPhotoPath ?? $oldPhotoPath,
        ]);

        if (! $updated) {
            if ($newPhotoPath) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            return back()->with('error', 'Profil gagal diperbarui. Foto profil sebelumnya tetap digunakan.')->withInput();
        }

        if ($newPhotoPath && $oldPhotoPath && $oldPhotoPath !== $newPhotoPath) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        return redirect()->route('profile.edit')->with('success', 'Profile berhasil diperbarui.');
    }

    public function toggleFavorite(Book $book): RedirectResponse
    {
        $favorite = FavoriteBook::where('id_user', Auth::id())->where('id_book', $book->id_book)->first();

        if ($favorite) {
            $favorite->delete();

            return back()->with('success', 'Buku dihapus dari favorit.');
        }

        FavoriteBook::firstOrCreate([
            'id_user' => Auth::id(),
            'id_book' => $book->id_book,
        ]);

        return back()->with('success', 'Buku ditambahkan ke favorit.');
    }

}
