<?php

namespace Database\Seeders;

use App\Models\CarModel;
use App\Models\Make;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MakeModelSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'Toyota' => ['Camry', 'Corolla', 'RAV4', 'Highlander', 'Venza', 'Land Cruiser', 'Prado', 'Hilux', 'Sienna', 'Avalon'],
            'Lexus' => ['RX 350', 'ES 350', 'IS 250', 'GX 460', 'LX 570', 'NX 300', 'GS 350'],
            'Mercedes-Benz' => ['C-Class', 'E-Class', 'S-Class', 'GLC', 'GLE', 'GLS', 'CLA', 'ML 350', 'G-Class'],
            'Honda' => ['Accord', 'Civic', 'CR-V', 'Pilot', 'Crosstour', 'HR-V'],
            'Hyundai' => ['Elantra', 'Sonata', 'Tucson', 'Santa Fe', 'Palisade', 'Accent'],
            'Kia' => ['Rio', 'Cerato', 'Sportage', 'Sorento', 'K5', 'Seltos'],
            'Ford' => ['Edge', 'Explorer', 'Escape', 'F-150', 'Mustang', 'Focus'],
            'Land Rover' => ['Range Rover', 'Range Rover Sport', 'Range Rover Velar', 'Range Rover Evoque', 'Discovery'],
            'BMW' => ['3 Series', '5 Series', 'X3', 'X5', 'X6', '7 Series'],
            'Nissan' => ['Altima', 'Sentra', 'Rogue', 'Pathfinder', 'Murano'],
        ];

        $order = 1;
        foreach ($catalog as $makeName => $models) {
            $make = Make::firstOrCreate(
                ['slug' => Str::slug($makeName)],
                ['name' => $makeName, 'sort_order' => $order++]
            );

            foreach ($models as $modelName) {
                CarModel::firstOrCreate(
                    ['make_id' => $make->id, 'slug' => Str::slug($modelName)],
                    ['name' => $modelName]
                );
            }
        }
    }
}
