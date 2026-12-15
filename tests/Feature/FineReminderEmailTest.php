<?php

namespace Tests\Feature;

use App\Mail\FineReminderMail;
use App\Models\Borrowing;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FineReminderEmailTest extends TestCase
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
            $table->string('email');
            $table->string('password');
            $table->string('role')->default('member');
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('books', function (Blueprint $table) {
            $table->id('id_book');
            $table->string('judul');
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('borrowings', function (Blueprint $table) {
            $table->id('id_borrowing');
            $table->unsignedBigInteger('id_user');
            $table->date('tanggal_pinjam');
            $table->date('tanggal_kembali');
            $table->date('returned_at')->nullable();
            $table->string('status')->default('dipinjam');
            $table->timestamp('fine_reminder_sent_at')->nullable();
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

    public function test_command_emails_only_unpaid_fines_and_does_not_repeat_reminders(): void
    {
        Mail::fake();

        $member = User::create([
            'nama' => 'Anggota Terlambat',
            'email' => 'terlambat@example.test',
            'password' => 'password',
        ]);
        $book = DB::table('books')->insertGetId([
            'judul' => 'Belajar Laravel',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_book');

        $overdue = Borrowing::create([
            'id_user' => $member->id_user,
            'tanggal_pinjam' => today()->subDays(10),
            'tanggal_kembali' => today()->subDays(2),
            'status' => 'dikembalikan',
        ]);
        DB::table('borrowing_details')->insert([
            'id_borrowing' => $overdue->id_borrowing,
            'id_book' => $book,
            'jumlah' => 1,
            'status' => 'dikembalikan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $notOverdueMember = User::create([
            'nama' => 'Anggota Tepat Waktu',
            'email' => 'tepatwaktu@example.test',
            'password' => 'password',
        ]);
        Borrowing::create([
            'id_user' => $notOverdueMember->id_user,
            'tanggal_pinjam' => today(),
            'tanggal_kembali' => today()->addDays(7),
            'status' => 'dipinjam',
        ]);

        $this->artisan('fines:send-reminders')->assertSuccessful();
        $this->artisan('fines:send-reminders')->assertSuccessful();

        Mail::assertSent(FineReminderMail::class, 1);
        Mail::assertSent(FineReminderMail::class, function (FineReminderMail $mail) use ($member): bool {
            $rendered = $mail->render();

            return $mail->hasTo($member->email)
                && $mail->amount === 2000
                && str_contains($rendered, 'Anggota Terlambat')
                && str_contains($rendered, 'Belajar Laravel')
                && str_contains($rendered, 'Rp2.000')
                && str_contains($rendered, 'Horizon Library');
        });
        $this->assertNotNull($overdue->fresh()->fine_reminder_sent_at);
    }
}
