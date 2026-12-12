<?php

namespace Modules\ComingSoon\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Modules\ComingSoon\Settings\ComingSoonSettings;
use Tests\TestCase;

class ComingSoonInstallTest extends TestCase
{
    use RefreshDatabase;

    private string $configPath;

    protected function setUp(): void
    {
        parent::setUp();

        // The command writes the application's config: a scratch folder, never the real one.
        $this->configPath = sys_get_temp_dir().'/coming-soon-install-'.uniqid();
        File::ensureDirectoryExists($this->configPath);
        $this->app->useConfigPath($this->configPath);
        $this->withHeaders(['Accept' => 'text/html']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->configPath);

        parent::tearDown();
    }

    public function test_after_install_a_signed_out_administrator_can_still_open_the_sign_in_page(): void
    {
        $this->artisan('coming-soon:install')->assertSuccessful();

        config(['coming-soon' => require config_path('coming-soon.php')]);
        $settings = app(ComingSoonSettings::class);
        $settings->enabled = true;
        $settings->save();

        $this->get(route('login'))->assertOk();
        $this->get('/')->assertRedirectToRoute('coming-soon.index');
    }

    public function test_it_keeps_open_only_the_sign_in_routes_the_application_has(): void
    {
        $expected = array_values(array_filter(['login', 'password.request', 'password.reset'], Route::has(...)));

        $this->artisan('coming-soon:install')->assertSuccessful();

        $this->assertSame($expected, (require config_path('coming-soon.php'))['except_routes']);
        $this->assertContains('login', $expected);
    }

    /** A cached config keeps the old, empty except_routes until it is rebuilt. */
    public function test_with_a_cached_config_it_says_to_rebuild_it(): void
    {
        // What the framework records at boot when the config came from bootstrap/cache.
        $this->app->instance('config_loaded_from_cache', true);

        $this->artisan('coming-soon:install')
            ->expectsOutputToContain('php artisan config:cache')
            ->assertSuccessful();
    }

    public function test_an_existing_config_is_left_as_it_is(): void
    {
        File::put(config_path('coming-soon.php'), "<?php\n\nreturn ['except_routes' => ['mine']];\n");

        $this->artisan('coming-soon:install')->assertSuccessful();

        $this->assertSame(['mine'], (require config_path('coming-soon.php'))['except_routes']);
    }
}
