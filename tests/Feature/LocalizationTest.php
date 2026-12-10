<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_language_switch_persists_in_session_and_profile(): void
    {
        $this->block();
        $resident = $this->resident();

        $this->actingAs($resident)->from('/resident/dashboard')->post('/language', ['locale' => 'ur'])
            ->assertRedirect('/resident/dashboard');

        $this->assertSame('ur', session('locale'));
        $this->assertSame('ur', $resident->refresh()->locale);

        $this->actingAs($resident)->get('/resident/dashboard')
            ->assertSee('dir="rtl"', false)
            ->assertSee('bootstrap.rtl.min.css', false);
    }

    public function test_guests_can_switch_language_on_public_pages(): void
    {
        foreach (['ur' => 'rtl', 'pa' => 'rtl', 'sd' => 'rtl', 'en' => 'ltr'] as $locale => $dir) {
            $this->post('/language', ['locale' => $locale]);
            $this->get('/')->assertOk()->assertSee('dir="'.$dir.'"', false)->assertSee(__('app.home.title', [], $locale));
        }
    }

    public function test_unsupported_locale_is_rejected(): void
    {
        $this->post('/language', ['locale' => 'fr'])->assertSessionHasErrors('locale');
    }

    public function test_every_locale_has_the_same_translation_keys(): void
    {
        $files = ['app', 'validation', 'auth', 'passwords', 'pagination'];

        foreach ($files as $file) {
            $base = array_keys(Arr::dot(require lang_path("en/$file.php")));

            foreach (array_diff(User::SUPPORTED_LOCALES, ['en']) as $locale) {
                $path = lang_path("$locale/$file.php");
                $this->assertFileExists($path);
                $keys = array_keys(Arr::dot(require $path));

                $this->assertSame([], array_values(array_diff($base, $keys)), "Missing keys in $locale/$file.php");
            }
        }
    }
}
