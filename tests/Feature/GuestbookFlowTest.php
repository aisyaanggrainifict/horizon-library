<?php

namespace Tests\Feature;

use App\Http\Controllers\GuestbookController;
use App\Models\GuestbookVisit;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GuestbookFlowTest extends TestCase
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
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('guestbook_visits', function (Blueprint $table) {
            $table->id('id_visit');
            $table->unsignedBigInteger('id_user');
            $table->timestamp('visited_at');
            $table->timestamps();
        });
    }

    public function test_qr_target_redirects_guests_to_login_and_returns_them_to_guestbook(): void
    {
        $user = $this->createUser('pengunjung@example.test', 'Pengunjung QR', 'member');

        $this->get(route('guestbook.index'))->assertRedirect(route('login'));
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect(route('guestbook.index'));

        $this->get(route('guestbook.index'))
            ->assertOk()
            ->assertSee($user->nama)
            ->assertSee('Konfirmasi Kedatangan');
    }

    public function test_user_confirms_arrival_with_server_timestamp_and_only_sees_own_history(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 5)->setTime(10, 30, 0));
        $user = $this->createUser('saya@example.test', 'Pengunjung Saya', 'member');
        $other = $this->createUser('lain@example.test', 'Pengunjung Lain', 'member');
        GuestbookVisit::create(['id_user' => $other->id_user, 'visited_at' => now()->subDay()]);

        $this->actingAs($user)
            ->post(route('guestbook.store'))
            ->assertRedirect(route('guestbook.index'))
            ->assertSessionHas('success');

        $visit = GuestbookVisit::where('id_user', $user->id_user)->firstOrFail();
        $this->assertSame(now()->toDateTimeString(), $visit->visited_at->toDateTimeString());

        $this->get(route('guestbook.index'))
            ->assertOk()
            ->assertSee('Pengunjung Saya')
            ->assertDontSee('Pengunjung Lain')
            ->assertSee('10:30:00');
    }

    public function test_admin_sees_all_visitors_and_a_qr_code_for_the_guestbook_link(): void
    {
        config(['app.url' => 'https://library.example.org']);
        $admin = $this->createUser('admin@example.test', 'Admin Guestbook', 'admin');
        $member = $this->createUser('member@example.test', 'Member Guestbook', 'member');
        GuestbookVisit::create(['id_user' => $member->id_user, 'visited_at' => now()]);

        $this->actingAs($admin)
            ->get('http://localhost/buku-tamu')
            ->assertOk()
            ->assertSee('Admin Guestbook')
            ->assertSee('Member Guestbook')
            ->assertSee(route('guestbook.qr.preview'))
            ->assertDontSee('api.qrserver.com')
            ->assertSee('https://library.example.org/buku-tamu')
            ->assertSee('Perbesar QR')
            ->assertSee('Unduh QR (SVG)')
            ->assertSee('Cetak QR');

        $this->post(route('guestbook.store'))->assertForbidden();
    }

    public function test_production_guestbook_qr_requires_a_public_https_app_url(): void
    {
        config([
            'app.env' => 'production',
            'app.url' => 'http://192.168.10.99:8000',
        ]);
        $admin = $this->createUser('production-admin@example.test', 'Admin Production', 'admin');

        $this->actingAs($admin)
            ->get('https://library.example.org/buku-tamu')
            ->assertOk()
            ->assertDontSee('192.168.10.99')
            ->assertDontSee(route('guestbook.qr.preview'));

        $this->get('https://library.example.org/admin/guestbook/qr-code/preview')
            ->assertNotFound();

        config(['app.url' => 'http://library.example.org']);

        $this->get('https://library.example.org/admin/guestbook/qr-code/preview')
            ->assertNotFound();

        config(['app.url' => 'https://library.example.org']);

        $this->get('https://library.example.org/buku-tamu')
            ->assertOk()
            ->assertSee('https://library.example.org/buku-tamu');
    }

    public function test_localhost_app_url_uses_detected_lan_address_for_the_qr(): void
    {
        config(['app.url' => 'http://localhost']);
        $this->app->instance(GuestbookController::class, new class extends GuestbookController
        {
            protected function localNetworkAddress(Request $request): ?string
            {
                return '192.168.1.25';
            }
        });
        $admin = $this->createUser('lan-admin@example.test', 'Admin LAN', 'admin');

        $this->actingAs($admin)
            ->get('http://localhost/buku-tamu')
            ->assertOk()
            ->assertSee('http://192.168.1.25/buku-tamu')
            ->assertSee(route('guestbook.qr.preview'))
            ->assertDontSee('api.qrserver.com');

        config(['app.url' => 'http://192.168.1.25:8000']);
        $this->get('http://localhost/buku-tamu')
            ->assertOk()
            ->assertSee('http://192.168.1.25:8000/buku-tamu')
            ->assertSee(route('guestbook.qr.preview'))
            ->assertDontSee('api.qrserver.com');
    }

    public function test_mobile_request_host_is_used_instead_of_a_stale_app_url(): void
    {
        config(['app.url' => 'http://192.168.10.99:8000']);
        $admin = $this->createUser('mobile-admin@example.test', 'Admin Mobile', 'admin');

        $this->actingAs($admin)
            ->get('http://192.168.10.20:8000/buku-tamu')
            ->assertOk()
            ->assertSee('http://192.168.10.20:8000/buku-tamu')
            ->assertDontSee('192.168.10.99');
    }

    public function test_admin_can_preview_and_download_a_locally_generated_svg_qr_code(): void
    {
        config(['app.url' => 'http://192.168.10.20:8000']);
        $admin = $this->createUser('qr-admin@example.test', 'Admin QR', 'admin');

        $this->actingAs($admin)
            ->get('http://localhost/admin/guestbook/qr-code/preview')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertSee('<svg', false);

        $this->get('http://localhost/admin/guestbook/qr-code')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertHeader('Content-Disposition', 'attachment; filename="buku-tamu-qr.svg"')
            ->assertSee('<svg', false);
    }

    public function test_new_mobile_attendance_routes_do_not_reuse_legacy_route_names(): void
    {
        $this->assertFalse(Route::has('user.absensi'));
        $this->assertFalse(Route::has('absensi.index'));
        $this->assertTrue(Route::has('attendance.check-in.show'));
        $this->assertTrue(Route::has('attendance.check-in.store'));
        $this->assertTrue(Route::has('admin.attendance.index'));
    }

    private function createUser(string $email, string $name, string $role): User
    {
        return User::create([
            'nama' => $name,
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => $role,
        ]);
    }
}
