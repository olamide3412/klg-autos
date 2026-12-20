<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\CarModel;
use App\Models\Make;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_xml_is_valid_and_includes_pages_and_cars(): void
    {
        $this->seed([CatalogSeeder::class, SettingsSeeder::class]);

        $make = Make::create(['name' => 'Toyota']);
        $model = CarModel::create(['make_id' => $make->id, 'name' => 'Camry']);
        Car::create([
            'make_id' => $make->id,
            'car_model_id' => $model->id,
            'title' => '2022 Toyota Camry XLE',
            'slug' => '2022-toyota-camry-xle',
            'year' => 2022,
            'price' => 28000000,
            'condition' => 'foreign_used',
            'status' => 'available',
        ]);

        $response = $this->get('/sitemap.xml');
        $response->assertStatus(200);
        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));

        $content = $response->getContent();
        $this->assertNotFalse(@simplexml_load_string($content), 'sitemap.xml must be valid XML');
        $this->assertStringContainsString('https://klgautos.com/', $content);
        $this->assertStringContainsString('/cars/2022-toyota-camry-xle', $content);
        $this->assertStringContainsString('/request-a-car', $content);
        $this->assertStringNotContainsString('/blog</loc>', $content);
    }

    public function test_robots_txt_includes_sitemap_and_disallows_admin(): void
    {
        $this->seed(SettingsSeeder::class);

        $response = $this->get('/robots.txt');
        $response->assertStatus(200);
        $content = $response->getContent();
        $this->assertStringContainsString('User-agent: *', $content);
        $this->assertStringContainsString('Disallow: /admin/', $content);
        $this->assertStringContainsString('Sitemap: https://klgautos.com/sitemap.xml', $content);
    }

    public function test_public_pages_render_ssr_seo_and_jsonld(): void
    {
        $this->seed([CatalogSeeder::class, SettingsSeeder::class]);

        $home = $this->get('/')->getContent();
        $this->assertStringContainsString('hreflang="en-NG"', $home);
        $this->assertStringContainsString('AutoDealer', $home);

        $faq = $this->get('/faq')->getContent();
        $this->assertStringContainsString('FAQPage', $faq);

        $login = $this->get('/login')->getContent();
        $this->assertStringContainsString('noindex, nofollow', $login);

        $emptyBlog = $this->get('/blog')->getContent();
        $this->assertStringContainsString('noindex, follow', $emptyBlog);
    }
}
