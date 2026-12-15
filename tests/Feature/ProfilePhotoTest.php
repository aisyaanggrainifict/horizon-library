<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
            'app.url' => 'http://localhost',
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
    }

    public function test_admin_and_user_can_save_and_view_profile_photos_on_the_current_host(): void
    {
        Storage::fake('public');

        foreach (['admin', 'member'] as $role) {
            $user = User::create([
                'nama' => ucfirst($role).' Test',
                'email' => $role.'@example.test',
                'password' => Hash::make('password123'),
                'role' => $role,
            ]);

            $this->actingAs($user)
                ->put(route('profile.update'), [
                    'nama' => $user->nama,
                    'email' => $user->email,
                    'photo' => UploadedFile::fake()->create($role.'.png', 10, 'image/png'),
                ], ['HTTP_HOST' => 'library.test'])
                ->assertRedirect(route('profile.edit'));

            $user->refresh();
            $this->assertNotNull($user->profile_photo_path);
            Storage::disk('public')->assertExists($user->profile_photo_path);

            $this->get(route('profile.edit'), ['HTTP_HOST' => 'library.test'])
                ->assertOk()
                ->assertSee('/storage/'.$user->profile_photo_path, false)
                ->assertDontSee('http://localhost/storage/'.$user->profile_photo_path, false);

            auth()->logout();
        }
    }
}
