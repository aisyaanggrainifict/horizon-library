<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserPortalFeatureTest extends TestCase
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
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('books', function (Blueprint $table) {
            $table->id('id_book');
            $table->string('judul');
            $table->string('penulis')->nullable();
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
    }

    public function test_guest_is_redirected_to_login_from_member_portal_pages(): void
    {
        $this->get(route('user.transactions'))->assertRedirect(route('login'));
        $this->get(route('user.borrowings'))->assertRedirect(route('login'));
        $this->get(route('user.fines'))->assertRedirect(route('login'));
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_member_can_open_portal_pages_without_existing_transactions(): void
    {
        $this->actingAs(User::create([
            'nama' => 'Anggota Uji',
            'email' => 'anggota@example.test',
            'password' => 'password',
            'role' => 'member',
        ]));

        $this->get(route('user.transactions'))
            ->assertOk()
            ->assertSee('Riwayat Transaksi')
            ->assertSee('Belum ada transaksi');

        $this->get(route('user.borrowings'))
            ->assertOk()
            ->assertSee('Peminjaman')
            ->assertSee('Belum ada peminjaman');

        $this->get(route('user.fines'))
            ->assertOk()
            ->assertSee('Denda')
            ->assertSee('Tidak ada denda');

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Informasi akun')
            ->assertSee('Anggota Uji');
    }
}
