<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminDemoSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthenticationTest extends TestCase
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
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::connection('sqlite')->create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function test_guest_is_sent_to_login_and_successful_login_can_logout(): void
    {
        $user = User::create([
            'nama' => 'Admin Uji',
            'email' => 'aisya.anggraini.fict@krw.horizon.ac.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $this->get('/dashboard')->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password123',
            'login_as' => 'admin',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        User::create([
            'nama' => 'Admin Uji',
            'email' => 'admin@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $this->post(route('login.store'), [
            'email' => 'admin@example.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_student_and_lecturer_can_each_log_in_with_their_own_password(): void
    {
        foreach ([
            ['admin', 'admin@krw.horizon.ac.id', 'admin-password'],
            ['member', 'mahasiswa.fict@krw.horizon.ac.id', 'student-password'],
            ['dosen', 'dosen@krw.horizon.ac.id', 'lecturer-password'],
        ] as [$role, $email, $password]) {
            User::create([
                'nama' => ucfirst($role).' Uji',
                'email' => $email,
                'password' => Hash::make($password),
                'role' => $role,
            ]);

            $destination = $role === 'admin' ? 'dashboard' : 'user.dashboard';
            $this->post(route('login.store'), compact('email', 'password'))
                ->assertRedirect(route($destination));
            $this->assertAuthenticated();

            if ($role !== 'admin') {
                $this->get(route('user.dashboard'))
                    ->assertOk()
                    ->assertSee($role === 'dosen' ? 'Ruang Dosen' : 'Ruang Mahasiswa');
            }

            $this->post(route('logout'))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_demo_admin_can_log_in_with_the_documented_seed_credentials(): void
    {
        (new UserSeeder)->run();
        $passwordHash = DB::table('users')
            ->where('email', 'admin@krw.horizon.ac.id')
            ->value('password');
        (new UserSeeder)->run();

        $this->assertSame(
            $passwordHash,
            DB::table('users')->where('email', 'admin@krw.horizon.ac.id')->value('password'),
        );
        $this->assertTrue(Hash::check('password', $passwordHash));

        $this->post(route('login.store'), [
            'email' => 'admin@krw.horizon.ac.id',
            'password' => 'password',
            'login_as' => 'admin',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs(User::where('email', 'admin@krw.horizon.ac.id')->firstOrFail());
    }

    public function test_admin_username_alias_authenticates_only_admin_with_valid_password(): void
    {
        (new UserSeeder)->run();

        $this->post(route('login.store'), [
            'email' => 'admin',
            'password' => 'wrong-password',
            'login_as' => 'admin',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.store'), [
            'email' => 'admin',
            'password' => 'password',
            'login_as' => 'admin',
        ])->assertRedirect(route('dashboard'));

        $admin = User::where('email', 'admin@krw.horizon.ac.id')->firstOrFail();
        $this->assertAuthenticatedAs($admin);
        $this->assertSame('admin', $admin->role);

        $this->post(route('logout'));
        $this->assertGuest();
    }

    public function test_admin_demo_seeder_updates_only_the_admin_password_as_a_hash(): void
    {
        $admin = User::create([
            'nama' => 'Admin Lokal',
            'email' => 'admin@krw.horizon.ac.id',
            'password' => Hash::make('old-admin-password'),
            'role' => 'admin',
        ]);
        $member = User::create([
            'nama' => 'Pengguna Tidak Diubah',
            'email' => 'member@krw.horizon.ac.id',
            'password' => Hash::make('member-password'),
            'role' => 'member',
        ]);
        $memberPassword = $member->password;

        (new AdminDemoSeeder)->run();

        $adminPassword = $admin->fresh()->password;
        $this->assertNotSame('password', $adminPassword);
        $this->assertTrue(Hash::check('password', $adminPassword));
        $this->assertSame($memberPassword, $member->fresh()->password);

        $this->post(route('login.store'), [
            'email' => 'admin',
            'password' => 'password',
            'login_as' => 'admin',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin->fresh());
    }

    public function test_login_normalizes_email_whitespace_and_case_but_still_checks_the_password(): void
    {
        User::create([
            'nama' => 'Admin Demo',
            'email' => 'admin@krw.horizon.ac.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $this->post(route('login.store'), [
            'email' => '  ADMIN@KRW.HORIZON.AC.ID ',
            'password' => 'wrong-password',
            'login_as' => 'admin',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.store'), [
            'email' => '  ADMIN@KRW.HORIZON.AC.ID ',
            'password' => 'password',
            'login_as' => 'admin',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs(User::where('email', 'admin@krw.horizon.ac.id')->firstOrFail());
    }

    public function test_single_login_routes_accounts_by_their_stored_role(): void
    {
        $admin = User::create([
            'nama' => 'Admin Uji',
            'email' => 'admin@krw.horizon.ac.id',
            'password' => Hash::make('secure-admin-password'),
            'role' => 'admin',
        ]);
        $user = User::create([
            'nama' => 'Pengguna Uji',
            'email' => 'pengguna@krw.horizon.ac.id',
            'password' => Hash::make('secure-user-password'),
            'role' => 'member',
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Email atau username')
            ->assertSee('Lupa password?')
            ->assertDontSee('Login sebagai Admin')
            ->assertDontSee('Login sebagai Pengguna');

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'secure-admin-password',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin);
        $styles = file_get_contents(resource_path('css/app.css'));
        $this->assertNotFalse($styles);
        $this->assertStringContainsString('.sidebar { overflow-y: auto;', $styles);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Koleksi Buku')
            ->assertSee('Pengguna')
            ->assertSee('Sirkulasi')
            ->assertSee('Layanan')
            ->assertSee('Akun')
            ->assertSee('Logout')
            ->assertSee('nav-group-toggle')
            ->assertSee('const closeSidebar', false);

        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('class="nav-group nav-group-active"', false)
            ->assertSee('open', false)
            ->assertSee('Data Pengguna');

        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'secure-user-password',
        ])->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_authenticated_user_can_change_password_and_old_password_is_required(): void
    {
        $user = User::create([
            'nama' => 'Mahasiswa Uji',
            'email' => 'mahasiswa.fict@krw.horizon.ac.id',
            'password' => Hash::make('old-password'),
            'role' => 'member',
        ]);

        $this->actingAs($user)
            ->get(route('password.edit'))
            ->assertOk()
            ->assertSee('Password lama')
            ->assertSee('Konfirmasi password baru');

        $this->put(route('password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));

        $this->put(route('password.update'), [
            'current_password' => 'old-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-mismatch',
        ])->assertSessionHasErrors('password');

        $this->put(route('password.update'), [
            'current_password' => 'old-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect(route('password.edit'))
            ->assertSessionHas('success');

        $storedPassword = $user->fresh()->password;
        $this->assertNotSame('new-password-123', $storedPassword);
        $this->assertTrue(Hash::check('new-password-123', $storedPassword));

        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'old-password',
        ])->assertSessionHasErrors('email');

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'new-password-123',
        ])->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_request_and_complete_a_password_reset(): void
    {
        Notification::fake();
        $user = User::create([
            'nama' => 'Pengguna Reset',
            'email' => 'reset@krw.horizon.ac.id',
            'password' => Hash::make('old-password'),
            'role' => 'member',
        ]);

        $this->get(route('password.request'))->assertOk()->assertSee('Lupa Password');
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status');
        Notification::assertSentTo($user, \Illuminate\Auth\Notifications\ResetPassword::class);

        $token = Password::createToken($user);
        $this->post(route('password.update.reset'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect(route('login'))->assertSessionHas('status');

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
    }
}
