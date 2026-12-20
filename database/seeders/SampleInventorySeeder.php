<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Models\CarModel;
use App\Models\Make;
use Illuminate\Database\Seeder;

/**
 * DEVELOPMENT-ONLY seeder.
 * Creates 4 clearly marked SAMPLE cars so you can preview filtering and layout.
 * Never run this in production. To remove sample cars later:
 *   php artisan tinker --execute="App\Models\Car::where('is_sample', true)->delete();"
 */
class SampleInventorySeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            if ($this->command) {
                $this->command->error('SampleInventorySeeder must not be run in production.');
            }

            return;
        }

        $samples = [
            [
                'make' => 'Toyota',
                'model' => 'Camry',
                'variant' => 'XLE',
                'year' => 2021,
                'price' => 26500000,
                'mileage' => 42000,
                'condition' => 'foreign_used',
                'body_type' => 'Sedan',
                'fuel_type' => 'Petrol',
                'transmission' => 'Automatic',
                'engine' => '2.5L 4-Cylinder',
                'drivetrain' => 'FWD',
                'exterior_color' => 'Midnight Black',
                'interior_color' => 'Beige Leather',
                'is_featured' => true,
                'model_3d_path' => '/models/sample-car.glb',
                'features' => ['Leather Seats', 'Sunroof', 'Reverse Camera', 'Apple CarPlay', 'Push to Start', 'Blind Spot Monitor'],
                'description' => 'SAMPLE LISTING — Replace with real KLG Autos inventory via the Admin dashboard or CSV import. Clean 2021 Toyota Camry XLE with low mileage and full inspection records.',
            ],
            [
                'make' => 'Lexus',
                'model' => 'RX 350',
                'variant' => 'F Sport',
                'year' => 2020,
                'price' => 44000000,
                'mileage' => 38500,
                'condition' => 'foreign_used',
                'body_type' => 'SUV',
                'fuel_type' => 'Petrol',
                'transmission' => 'Automatic',
                'engine' => '3.5L V6',
                'drivetrain' => 'AWD',
                'exterior_color' => 'Pearl White',
                'interior_color' => 'Red Leather',
                'is_featured' => true,
                'features' => ['Panoramic Roof', '360 Camera', 'Navigation', 'Heated & Ventilated Seats', 'Power Tailgate', 'Mark Levinson Audio'],
                'description' => 'SAMPLE LISTING — Replace with real KLG Autos inventory. Refined 2020 Lexus RX 350 F Sport SUV.',
            ],
            [
                'make' => 'Mercedes-Benz',
                'model' => 'GLE',
                'variant' => 'GLE 450 4MATIC',
                'year' => 2024,
                'price' => 135000000,
                'mileage' => 50,
                'condition' => 'new',
                'body_type' => 'SUV',
                'fuel_type' => 'Hybrid',
                'transmission' => 'Automatic',
                'engine' => '3.0L Inline-6 Turbo Mild Hybrid',
                'drivetrain' => 'AWD',
                'exterior_color' => 'Obsidian Black',
                'interior_color' => 'Espresso Brown',
                'is_featured' => true,
                'features' => ['MBUX Dual Display', 'Burmester Sound', 'Ambient Lighting', 'Air Suspension', 'Adaptive Cruise Control', 'Keyless Go'],
                'description' => 'SAMPLE LISTING — Replace with real KLG Autos inventory. Brand new 2024 Mercedes-Benz GLE 450 4MATIC.',
            ],
            [
                'make' => 'Honda',
                'model' => 'Accord',
                'variant' => 'EX-L',
                'year' => 2018,
                'price' => 14500000,
                'mileage' => 89000,
                'condition' => 'nigerian_used',
                'body_type' => 'Sedan',
                'fuel_type' => 'Petrol',
                'transmission' => 'Automatic',
                'engine' => '1.5L Turbo 4-Cylinder',
                'drivetrain' => 'FWD',
                'exterior_color' => 'Modern Steel Metallic',
                'interior_color' => 'Black Leather',
                'is_featured' => false,
                'features' => ['Leather Interior', 'Sunroof', 'Lane Keep Assist', 'Reverse Camera', 'Bluetooth Audio'],
                'description' => 'SAMPLE LISTING — Replace with real KLG Autos inventory. Well-maintained Nigerian used 2018 Honda Accord EX-L.',
            ],
        ];

        foreach ($samples as $item) {
            $make = Make::firstOrCreate(['name' => $item['make']]);
            $model = CarModel::firstOrCreate(['make_id' => $make->id, 'name' => $item['model']]);
            $title = trim("[SAMPLE] {$item['year']} {$item['make']} {$item['model']} {$item['variant']}");

            Car::firstOrCreate(
                ['title' => $title],
                [
                    'make_id' => $make->id,
                    'car_model_id' => $model->id,
                    'slug' => Car::generateUniqueSlug($title),
                    'variant' => $item['variant'],
                    'year' => $item['year'],
                    'price' => $item['price'],
                    'mileage' => $item['mileage'],
                    'condition' => $item['condition'],
                    'body_type' => $item['body_type'],
                    'fuel_type' => $item['fuel_type'],
                    'transmission' => $item['transmission'],
                    'engine' => $item['engine'],
                    'drivetrain' => $item['drivetrain'],
                    'exterior_color' => $item['exterior_color'],
                    'interior_color' => $item['interior_color'],
                    'description' => $item['description'],
                    'features' => $item['features'],
                    'status' => 'available',
                    'is_featured' => $item['is_featured'],
                    'is_sample' => true,
                    'model_3d_path' => $item['model_3d_path'] ?? null,
                ]
            );
        }
    }
}
