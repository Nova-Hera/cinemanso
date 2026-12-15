<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;
use Mockery;
use Tests\TestCase;

class ProfileMediaTest extends TestCase
{
    use RefreshDatabase;

    private const PHOTO = 'profile-pictures/old.jpg';
    private const BANNER = 'banners/old.jpg';
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->user = User::factory()->create(['profile_picture' => self::PHOTO, 'banner' => self::BANNER]);
        $this->actingAs($this->user);
        foreach ([self::PHOTO, self::BANNER] as $path) {
            Storage::disk('public')->put($path, 'original');
        }
    }

    private function assertUnchanged(): void
    {
        $this->assertSame(self::PHOTO, $this->user->profile_picture);
        $this->assertSame(self::BANNER, $this->user->banner);
        $this->assertDatabaseHas('users', [
            'id' => $this->user->id, 'profile_picture' => self::PHOTO, 'banner' => self::BANNER,
        ]);
        $this->assertEqualsCanonicalizing([self::PHOTO, self::BANNER], Storage::disk('public')->allFiles());
    }

    public function test_failed_banner_write_also_discards_the_new_photo(): void
    {
        $public = Storage::disk('public');
        $disk = Mockery::mock($public)->makePartial();
        $disk->shouldReceive('put')->twice()->andReturnUsing(function ($path, $stream) use ($public) {
            return str_starts_with($path, 'banners/') ? false : $public->put($path, $stream);
        });
        Storage::set('public', $disk);

        Volt::test('settings.profile')
            ->set('photo', UploadedFile::fake()->image('photo.jpg'))
            ->set('banner', UploadedFile::fake()->image('banner.jpg'))
            ->call('updateProfileInformation')
            ->assertHasErrors(['banner'])
            ->assertNotDispatched('profile-updated');

        $this->assertUnchanged();
    }

    public function test_cancelled_save_preserves_both_original_files(): void
    {
        User::saving(fn () => false);

        Volt::test('settings.profile')
            ->set('photo', UploadedFile::fake()->image('photo.jpg'))
            ->set('banner', UploadedFile::fake()->image('banner.jpg'))
            ->call('updateProfileInformation')
            ->assertHasErrors(['profile'])
            ->assertNotDispatched('profile-updated');

        $this->assertUnchanged();
    }

    public function test_failed_banner_removal_preserves_the_file_and_the_profile(): void
    {
        User::saving(fn () => throw new \RuntimeException('Simulated write failure.'));

        Volt::test('settings.profile')
            ->call('removeBanner')
            ->assertHasErrors(['profile'])
            ->assertSet('banner_path', self::BANNER);

        $this->assertUnchanged();
    }
}
