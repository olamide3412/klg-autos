<?php

namespace Tests\Feature;

use App\Enums\RoleEnums;
use App\Mail\CarRequestConfirmationMail;
use App\Mail\CarRequestNotificationMail;
use App\Models\Car;
use App\Models\CarModel;
use App\Models\Make;
use App\Models\Setting;
use App\Models\User;
use App\Services\CarCsvImporter;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KlgAutosFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
    }

    public function test_car_request_emails_all_configured_recipients_and_customer(): void
    {
        Mail::fake();

        Setting::set('notifications.request_emails', ['sales1@klgautos.com', 'sales2@klgautos.com'], 'notifications');

        $response = $this->post('/request-a-car', [
            'name' => 'Amina Bello',
            'email' => 'amina@example.com',
            'phone' => '08031234567',
            'make' => 'Toyota',
            'model' => 'Camry',
            'condition' => 'foreign_used',
            'year_from' => 2019,
            'year_to' => 2022,
            'budget_min' => 20000000,
            'budget_max' => 30000000,
            'timeline' => 'within_1_month',
            'notes' => 'Prefer black interior.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('car_requests', [
            'name' => 'Amina Bello',
            'make' => 'Toyota',
            'model' => 'Camry',
            'status' => 'new',
        ]);

        Mail::assertSent(CarRequestNotificationMail::class, function ($mail) {
            return $mail->hasTo('sales1@klgautos.com') && $mail->hasTo('sales2@klgautos.com');
        });

        Mail::assertSent(CarRequestConfirmationMail::class, function ($mail) {
            return $mail->hasTo('amina@example.com');
        });
    }

    public function test_car_request_falls_back_to_public_contact_email_when_list_is_empty(): void
    {
        Mail::fake();
        Log::spy();

        Setting::set('notifications.request_emails', [], 'notifications');
        Setting::set('contact.email', 'info@klgautos.com', 'contact');

        $this->post('/request-a-car', [
            'name' => 'Tunde Ade',
            'phone' => '+2348090001111',
            'make' => 'Lexus',
            'model' => 'RX 350',
            'condition' => 'any',
            'timeline' => 'asap',
        ])->assertRedirect();

        Mail::assertSent(CarRequestNotificationMail::class, fn ($mail) => $mail->hasTo('info@klgautos.com'));
        Mail::assertNotSent(CarRequestConfirmationMail::class);
    }

    public function test_settings_are_cached_and_only_admins_can_access_settings_routes(): void
    {
        Setting::set('contact.phone', '+234 801 111 2222', 'contact');
        $this->assertSame('+234 801 111 2222', setting('contact.phone'));
        $this->assertTrue(Cache::has(Setting::CACHE_KEY));

        Setting::set('contact.phone', '+234 809 999 8888', 'contact');
        $this->assertSame('+234 809 999 8888', setting('contact.phone'));

        $staff = User::create([
            'name' => 'Sales Staff',
            'email' => 'staff@klgautos.com',
            'password' => Hash::make('secret123'),
            'role' => RoleEnums::Staff->value,
        ]);

        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@klgautos.com',
            'password' => Hash::make('secret123'),
            'role' => RoleEnums::Administrator->value,
        ]);

        $this->actingAs($staff)->get('/admin/settings')->assertRedirect('/dashboard');
        $this->actingAs($staff)->post('/admin/settings', ['contact' => ['phone' => '+234 000']])->assertRedirect('/dashboard');

        $this->actingAs($admin)->get('/admin/settings')->assertStatus(200);
    }

    public function test_inventory_filters_work_correctly(): void
    {
        $toyota = Make::create(['name' => 'Toyota']);
        $camry = CarModel::create(['make_id' => $toyota->id, 'name' => 'Camry']);
        $lexus = Make::create(['name' => 'Lexus']);
        $rx = CarModel::create(['make_id' => $lexus->id, 'name' => 'RX 350']);

        Car::create([
            'make_id' => $toyota->id,
            'car_model_id' => $camry->id,
            'title' => '2021 Toyota Camry XLE',
            'slug' => '2021-toyota-camry-xle',
            'year' => 2021,
            'price' => 25000000,
            'condition' => 'foreign_used',
            'body_type' => 'Sedan',
            'status' => 'available',
            'model_3d_path' => '/models/sample-car.glb',
        ]);

        Car::create([
            'make_id' => $lexus->id,
            'car_model_id' => $rx->id,
            'title' => '2018 Lexus RX 350',
            'slug' => '2018-lexus-rx-350',
            'year' => 2018,
            'price' => 42000000,
            'condition' => 'nigerian_used',
            'body_type' => 'SUV',
            'status' => 'available',
        ]);

        $this->assertCount(1, Car::filter(['make' => 'toyota'])->get());
        $this->assertCount(1, Car::filter(['condition' => 'nigerian_used'])->get());
        $this->assertCount(1, Car::filter(['price_max' => 30000000])->get());
        $this->assertCount(1, Car::filter(['year_from' => 2020])->get());
        $this->assertCount(1, Car::filter(['has_3d' => true])->get());
        $this->assertCount(1, Car::filter(['search' => 'Lexus'])->get());
    }

    public function test_csv_importer_imports_valid_rows_and_reports_invalid_rows(): void
    {
        $csv = implode("\n", [
            'make,model,variant,year,price,mileage,condition,body_type,features',
            'Honda,Accord,EX-L,2020,22000000,50000,foreign_used,Sedan,Sunroof|Leather Seats',
            'Ford,,SE,2020,not-a-number,10000,invalid_cond,Sedan,',
        ]);

        $tmp = tempnam(sys_get_temp_dir(), 'klg_csv_');
        file_put_contents($tmp, $csv);

        try {
            $report = (new CarCsvImporter)->import($tmp);
        } finally {
            @unlink($tmp);
        }

        $this->assertSame(1, $report['imported']);
        $this->assertSame(1, $report['failed']);
        $this->assertDatabaseHas('cars', ['title' => '2020 Honda Accord EX-L', 'price' => 22000000]);
    }

    public function test_car_request_accepts_year_to_without_year_from(): void
    {
        Mail::fake();

        $this->post('/request-a-car', [
            'name' => 'Ibrahim Musa',
            'phone' => '08020001111',
            'make' => 'Toyota',
            'model' => 'Corolla',
            'condition' => 'foreign_used',
            'year_to' => 2023,
            'timeline' => 'flexible',
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_admin_pages_load_and_car_model_must_match_make(): void
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'super@klgautos.com',
            'password' => Hash::make('secret123'),
            'role' => RoleEnums::SuperAdministrator->value,
        ]);

        foreach (['/dashboard', '/admin/cars', '/admin/cars/create', '/admin/cars/import', '/admin/makes', '/admin/requests', '/admin/messages', '/admin/faqs', '/admin/blog', '/admin/blog/create', '/admin/testimonials', '/admin/profile', '/admin/settings'] as $uri) {
            $this->actingAs($admin)->get($uri)->assertStatus(200);
        }

        $this->get('/testimonials')->assertStatus(200);
        $this->get('/blog')->assertStatus(200);

        $toyota = Make::create(['name' => 'Toyota']);
        $honda = Make::create(['name' => 'Honda']);
        $civic = CarModel::create(['make_id' => $honda->id, 'name' => 'Civic']);

        $this->actingAs($admin)->post('/admin/cars', [
            'make_id' => $toyota->id,
            'car_model_id' => $civic->id,
            'year' => 2022,
            'price' => 20000000,
            'condition' => 'foreign_used',
            'status' => 'available',
        ])->assertSessionHasErrors('car_model_id');

        $this->get('/non-existent-page-xyz')->assertStatus(404);
        $this->get('/missing-file.js')->assertStatus(404);
    }

    public function test_contact_form_emails_all_recipients_and_glb_upload_and_exports_work(): void
    {
        Mail::fake();
        Storage::fake('public');

        Setting::set('notifications.contact_emails', ['desk1@klgautos.com', 'desk2@klgautos.com'], 'notifications');

        $this->post('/contact', [
            'name' => 'Ngozi Eze',
            'email' => 'ngozi@example.com',
            'phone' => '08051112233',
            'subject' => 'Showroom Visit',
            'message' => 'Can I inspect a Camry tomorrow?',
        ])->assertRedirect()->assertSessionHasNoErrors();

        Mail::assertSent(\App\Mail\ContactMessageNotificationMail::class, fn ($m) => $m->hasTo('desk1@klgautos.com') && $m->hasTo('desk2@klgautos.com'));

        $admin = User::create([
            'name' => 'Admin 2',
            'email' => 'admin2@klgautos.com',
            'password' => Hash::make('secret123'),
            'role' => RoleEnums::Administrator->value,
        ]);

        // Valid GLB magic bytes ("glTF")
        $validGlb = UploadedFile::fake()->createWithContent('car.glb', "glTF\x02\x00\x00\x00" . str_repeat("\x00", 64));
        $this->actingAs($admin)->postJson('/admin/upload-model', ['model' => $validGlb])
            ->assertStatus(200)
            ->assertJsonStructure(['url']);

        // Invalid GLB content
        $badGlb = UploadedFile::fake()->createWithContent('fake.glb', 'not-a-gltf-file');
        $this->actingAs($admin)->postJson('/admin/upload-model', ['model' => $badGlb])
            ->assertStatus(422);

        // CSV template & requests export & car detail page
        $this->actingAs($admin)->get('/admin/cars/import/template')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/requests/export')->assertStatus(200);

        $make = Make::create(['name' => 'Kia']);
        $model = CarModel::create(['make_id' => $make->id, 'name' => 'Sportage']);
        Car::create([
            'make_id' => $make->id,
            'car_model_id' => $model->id,
            'title' => '2023 Kia Sportage',
            'slug' => '2023-kia-sportage',
            'year' => 2023,
            'price' => 35000000,
            'condition' => 'new',
            'status' => 'available',
        ]);
        $this->get('/cars/2023-kia-sportage')->assertStatus(200)->assertSee('2023 Kia Sportage');
    }

    public function test_database_and_sample_seeders_run_cleanly_and_are_idempotent(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'admin@klgautos.com']);
        $this->assertDatabaseHas('makes', ['slug' => 'toyota']);
        $this->assertDatabaseHas('car_models', ['slug' => 'camry']);
        $this->assertDatabaseHas('services', ['slug' => 'car-sales']);
        $this->assertGreaterThanOrEqual(6, \App\Models\Faq::count());
        $this->assertSame(1, \App\Models\HeroSlide::count());
        $this->assertSame(0, Car::count()); // DatabaseSeeder must NOT seed sample cars

        $this->seed(\Database\Seeders\SampleInventorySeeder::class);
        $this->seed(\Database\Seeders\SampleInventorySeeder::class);
        $this->assertSame(4, Car::where('is_sample', true)->count());
    }

    public function test_page_visit_analytics_tracks_deduplicates_and_renders_dashboard(): void
    {
        $make = Make::create(['name' => 'Lexus']);
        $model = CarModel::create(['make_id' => $make->id, 'name' => 'GX 460']);
        $car = Car::create([
            'make_id' => $make->id,
            'car_model_id' => $model->id,
            'title' => '2022 Lexus GX 460',
            'slug' => '2022-lexus-gx-460',
            'year' => 2022,
            'price' => 65000000,
            'condition' => 'foreign_used',
            'status' => 'available',
        ]);

        // Visit homepage + car page from mobile UA
        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148')
            ->get('/')
            ->assertStatus(200);

        // Repeat visit within 5-minute cooldown should be deduplicated
        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148')
            ->get('/')
            ->assertStatus(200);

        $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0')
            ->get('/cars/2022-lexus-gx-460')
            ->assertStatus(200);

        // Bot should be ignored
        $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)')
            ->get('/about')
            ->assertStatus(200);

        $this->assertDatabaseHas('page_visit_stats', [
            'route_name' => 'home',
            'portal' => 'public',
            'car_id' => 0,
            'device_type' => 'mobile',
            'visits_count' => 1,
        ]);

        $this->assertDatabaseHas('page_visit_stats', [
            'route_name' => 'cars.show',
            'portal' => 'public',
            'car_id' => $car->id,
            'device_type' => 'desktop',
            'visits_count' => 1,
        ]);

        $this->assertDatabaseMissing('page_visit_stats', ['route_name' => 'about']);

        $admin = User::create([
            'name' => 'Analytics Admin',
            'email' => 'analytics@klgautos.com',
            'password' => Hash::make('secret123'),
            'role' => RoleEnums::Administrator->value,
        ]);

        $this->actingAs($admin)
            ->get('/admin/analytics')
            ->assertStatus(200);
    }

    public function test_homepage_renders_enhanced_props_without_duplicate_autodealer_jsonld(): void
    {
        $toyota = Make::create(['name' => 'Toyota']);
        $camry = CarModel::create(['make_id' => $toyota->id, 'name' => 'Camry']);

        Car::create([
            'make_id' => $toyota->id,
            'car_model_id' => $camry->id,
            'title' => '2022 Toyota Camry SE',
            'slug' => '2022-toyota-camry-se',
            'year' => 2022,
            'price' => 28000000,
            'condition' => 'foreign_used',
            'body_type' => 'Sedan',
            'status' => 'available',
            'is_featured' => true,
            'model_3d_path' => '/models/sample-car.glb',
        ]);

        Car::create([
            'make_id' => $toyota->id,
            'car_model_id' => $camry->id,
            'title' => '2024 Toyota Camry XLE',
            'slug' => '2024-toyota-camry-xle',
            'year' => 2024,
            'price' => 52000000,
            'condition' => 'new',
            'body_type' => 'Sedan',
            'status' => 'available',
        ]);

        \App\Models\Faq::create([
            'category' => 'Buying',
            'question' => 'Can I inspect a car before buying?',
            'answer' => 'Yes, showroom inspections are welcome.',
            'sort_order' => 1,
            'is_published' => true,
        ]);

        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertInertia(fn ($page) => $page
            ->component('Home')
            ->where('conditionCounts.new', 1)
            ->where('conditionCounts.foreign_used', 1)
            ->where('conditionCounts.nigerian_used', 0)
            ->where('stats.available_cars', 2)
            ->where('stats.makes_count', 1)
            ->where('stats.models_3d_count', 1)
            ->has('bodyTypes', 1)
            ->has('faqs', 1)
            ->has('showcase3d')
        );

        $this->assertSame(1, substr_count($response->getContent(), '"@type":"AutoDealer"'));
    }

    public function test_staff_login_enforces_turnstile_and_active_status(): void
    {
        config([
            'services.turnstile.site_key' => 'test-site-key',
            'services.turnstile.secret_key' => 'test-secret-key',
        ]);

        $this->get('/login')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Auth/Login')
                ->where('turnstileSiteKey', 'test-site-key')
            );

        User::create([
            'name' => 'Disabled Staff',
            'username' => 'disabledstaff',
            'email' => 'disabled@klgautos.com',
            'password' => Hash::make('secret123'),
            'role' => RoleEnums::Staff->value,
            'status' => \App\Enums\StatusEnums::Disable->value,
        ]);

        User::create([
            'name' => 'Active Admin',
            'username' => 'activeadmin',
            'email' => 'active@klgautos.com',
            'password' => Hash::make('secret123'),
            'role' => RoleEnums::Administrator->value,
            'status' => \App\Enums\StatusEnums::Enable->value,
        ]);

        // Missing token
        $this->post('/login', [
            'login' => 'active@klgautos.com',
            'password' => 'secret123',
        ])->assertSessionHasErrors('cf_turnstile_response');

        // Mock Turnstile API based on token value (Http::fake stacks stubs per test)
        \Illuminate\Support\Facades\Http::fake([
            'challenges.cloudflare.com/*' => fn ($request) => \Illuminate\Support\Facades\Http::response([
                'success' => ($request['response'] ?? '') === 'good-token',
            ]),
        ]);

        // Invalid token
        $this->post('/login', [
            'login' => 'active@klgautos.com',
            'password' => 'secret123',
            'cf_turnstile_response' => 'bad-token',
        ])->assertSessionHasErrors('cf_turnstile_response');

        // Valid token, disabled user
        $this->post('/login', [
            'login' => 'disabled@klgautos.com',
            'password' => 'secret123',
            'cf_turnstile_response' => 'good-token',
        ])->assertSessionHasErrors('login');
        $this->assertGuest();

        // Valid token, active user
        $this->post('/login', [
            'login' => 'active@klgautos.com',
            'password' => 'secret123',
            'cf_turnstile_response' => 'good-token',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_admin_can_switch_public_theme_mode_between_dark_and_light(): void
    {
        $admin = User::create([
            'name' => 'Theme Admin',
            'email' => 'themeadmin@klgautos.com',
            'password' => Hash::make('secret123'),
            'role' => RoleEnums::Administrator->value,
        ]);

        // Default is dark
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('data-public-theme="dark"', false)
            ->assertInertia(fn ($page) => $page->where('site.public_theme', 'dark'));

        // Invalid value is rejected
        $this->actingAs($admin)
            ->post('/admin/settings', ['general' => ['public_theme' => 'neon']])
            ->assertSessionHasErrors('general.public_theme');

        // Switch to light mode
        $this->actingAs($admin)
            ->post('/admin/settings', ['general' => ['public_theme' => 'light']])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('data-public-theme="light"', false)
            ->assertInertia(fn ($page) => $page->where('site.public_theme', 'light'));
    }

    public function test_admin_can_upload_and_save_light_and_dark_brand_logos(): void
    {
        Storage::fake('public');

        $admin = User::create([
            'name' => 'Logo Admin',
            'email' => 'logoadmin@klgautos.com',
            'password' => Hash::make('secret123'),
            'role' => RoleEnums::Administrator->value,
        ]);

        // Upload PNG logo for light background
        $lightBgLogo = UploadedFile::fake()->image('logo-light-bg.png', 400, 120);
        $lightBgResponse = $this->actingAs($admin)
            ->postJson('/admin/upload-image', ['image' => $lightBgLogo, 'folder' => 'branding'])
            ->assertStatus(200)
            ->assertJsonStructure(['url']);
        $logoUrl = $lightBgResponse->json('url');
        $this->assertStringStartsWith('/storage/branding/', $logoUrl);

        // Upload PNG logo for dark background
        $darkBgLogo = UploadedFile::fake()->image('logo-dark-bg.png', 400, 120);
        $darkBgResponse = $this->actingAs($admin)
            ->postJson('/admin/upload-image', ['image' => $darkBgLogo, 'folder' => 'branding'])
            ->assertStatus(200)
            ->assertJsonStructure(['url']);
        $logoLightUrl = $darkBgResponse->json('url');
        $this->assertStringStartsWith('/storage/branding/', $logoLightUrl);

        // Upload ICO favicon
        $icoBytes = "\x00\x00\x01\x00\x01\x00\x10\x10\x00\x00\x01\x00\x20\x00\x68\x04\x00\x00\x16\x00\x00\x00" . str_repeat("\x00", 64);
        $favicon = UploadedFile::fake()->createWithContent('favicon.ico', $icoBytes);
        $faviconResponse = $this->actingAs($admin)
            ->postJson('/admin/upload-image', ['image' => $favicon, 'folder' => 'branding'])
            ->assertStatus(200)
            ->assertJsonStructure(['url']);
        $this->assertStringStartsWith('/storage/branding/', $faviconResponse->json('url'));

        // Save logo settings
        $this->actingAs($admin)
            ->post('/admin/settings', [
                'general' => [
                    'logo_url' => $logoUrl,
                    'logo_light_url' => $logoLightUrl,
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // Verify shared Inertia site props on homepage, login, and dashboard
        $this->get('/')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('site.logo_url', $logoUrl)
                ->where('site.logo_light_url', $logoLightUrl)
            );

        $this->get('/dashboard')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('site.logo_url', $logoUrl)
                ->where('site.logo_light_url', $logoLightUrl)
            );

        auth()->logout();
        $this->get('/login')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('site.logo_url', $logoUrl)
                ->where('site.logo_light_url', $logoLightUrl)
            );
    }

    public function test_car_image_cleanup_deletes_removed_and_deleted_car_photos_safely(): void
    {
        Storage::fake('public');

        $admin = User::create([
            'name' => 'Car Cleanup Admin',
            'email' => 'carcleanup@klgautos.com',
            'password' => Hash::make('secret123'),
            'role' => RoleEnums::Administrator->value,
        ]);

        $make = Make::create(['name' => 'Honda']);
        $model = CarModel::create(['make_id' => $make->id, 'name' => 'Accord']);

        $url1 = $this->actingAs($admin)
            ->postJson('/admin/upload-image', [
                'image' => UploadedFile::fake()->image('front.jpg', 1200, 800),
                'folder' => 'cars',
            ])
            ->assertStatus(200)
            ->json('url');

        $url2 = $this->actingAs($admin)
            ->postJson('/admin/upload-image', [
                'image' => UploadedFile::fake()->image('rear.jpg', 1200, 800),
                'folder' => 'cars',
            ])
            ->assertStatus(200)
            ->json('url');

        $disk1 = ltrim(substr($url1, strlen('/storage/')), '/');
        $disk2 = ltrim(substr($url2, strlen('/storage/')), '/');

        Storage::disk('public')->assertExists($disk1);
        Storage::disk('public')->assertExists($disk2);

        $basePayload = [
            'make_id' => $make->id,
            'car_model_id' => $model->id,
            'title' => '2021 Honda Accord Sport',
            'year' => 2021,
            'price' => 24000000,
            'condition' => 'foreign_used',
            'status' => 'available',
        ];

        $this->actingAs($admin)
            ->post('/admin/cars', [
                ...$basePayload,
                'images' => [
                    ['path' => $url1, 'alt' => 'Front', 'is_primary' => true],
                    ['path' => $url2, 'alt' => 'Rear', 'is_primary' => false],
                ],
            ])
            ->assertRedirect(route('admin.cars.index'));

        $car1 = Car::firstOrFail();

        // Update car 1 removing image 2 → image 2 should be deleted from disk, image 1 kept
        $this->actingAs($admin)
            ->put("/admin/cars/{$car1->id}", [
                ...$basePayload,
                'images' => [
                    ['path' => $url1, 'alt' => 'Front', 'is_primary' => true],
                ],
            ])
            ->assertRedirect(route('admin.cars.index'));

        Storage::disk('public')->assertExists($disk1);
        Storage::disk('public')->assertMissing($disk2);

        // Create car 2 sharing image 1
        $this->actingAs($admin)
            ->post('/admin/cars', [
                ...$basePayload,
                'title' => '2022 Honda Accord Touring',
                'year' => 2022,
                'images' => [
                    ['path' => $url1, 'alt' => 'Shared Front', 'is_primary' => true],
                ],
            ])
            ->assertRedirect(route('admin.cars.index'));

        $car2 = Car::where('id', '!=', $car1->id)->firstOrFail();

        // Deleting car 1 must NOT delete shared image 1
        $this->actingAs($admin)
            ->delete("/admin/cars/{$car1->id}")
            ->assertRedirect(route('admin.cars.index'));

        Storage::disk('public')->assertExists($disk1);

        // Deleting car 2 removes the last reference → image 1 must be deleted
        $this->actingAs($admin)
            ->delete("/admin/cars/{$car2->id}")
            ->assertRedirect(route('admin.cars.index'));

        Storage::disk('public')->assertMissing($disk1);
    }
}
