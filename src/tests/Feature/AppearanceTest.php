<?php

namespace Tests\Feature;

use Tests\TestCase;

final class AppearanceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_both_login_locales_use_each_configured_palette_and_the_same_layout(): void
    {
        $palettes = config('appearance.palettes');
        preg_match_all('/^\[data-palette="([^"]+)"\]/m', file_get_contents(resource_path('css/palettes.css')), $rules);
        $this->assertSame($palettes, $rules[1]);
        $this->assertCount(5, $palettes);

        foreach ($palettes as $palette) {
            config(['appearance.default' => $palette]);

            foreach (['fa' => 'rtl', 'en' => 'ltr'] as $locale => $direction) {
                $this->get("/$locale/login")->assertOk()
                    ->assertSee("lang=\"$locale\" dir=\"$direction\" data-palette=\"$palette\"", false)
                    ->assertSee('data-layout="authentication"', false)
                    ->assertSee('autocomplete="current-password"', false);
            }
        }
    }

    public function test_invalid_config_and_query_parameters_do_not_select_a_palette(): void
    {
        config(['appearance.default' => 'not-in-the-catalog']);

        $this->get('/en/login?palette=forest')->assertOk()
            ->assertSee('data-palette="navy-gold"', false)
            ->assertDontSee('data-palette="forest"', false);
    }
}
