<?php

namespace Tests\Feature;

use Database\Seeders\CatalogSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_return_successful_response(): void
    {
        $this->seed([CatalogSeeder::class, SettingsSeeder::class]);

        foreach (['/', '/cars', '/request-a-car', '/about', '/services', '/faq', '/contact', '/privacy-policy', '/terms'] as $uri) {
            $this->get($uri)->assertStatus(200);
        }
    }

    public function test_inventory_alias_redirects_to_cars(): void
    {
        $this->get('/inventory?condition=new')->assertRedirect('/cars?condition=new');
    }
}
