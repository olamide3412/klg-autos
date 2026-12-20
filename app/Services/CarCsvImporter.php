<?php

namespace App\Services;

use App\Enums\CarCondition;
use App\Enums\CarStatus;
use App\Models\Car;
use App\Models\CarImage;
use App\Models\CarModel;
use App\Models\Make;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CarCsvImporter
{
    public const COLUMNS = [
        'make',
        'model',
        'variant',
        'title',
        'year',
        'price',
        'mileage',
        'condition',
        'body_type',
        'fuel_type',
        'transmission',
        'engine',
        'drivetrain',
        'exterior_color',
        'interior_color',
        'vin',
        'description',
        'features',
        'status',
        'is_featured',
        'image_urls',
    ];

    /**
     * @return array{imported: int, failed: int, errors: array<int, array{row: int, messages: array<int, string>}>}
     */
    public function import(string $filePath): array
    {
        $handle = fopen($filePath, 'rb');
        if (! $handle) {
            return ['imported' => 0, 'failed' => 1, 'errors' => [['row' => 0, 'messages' => ['Could not open uploaded CSV file.']]]];
        }

        // Strip UTF-8 BOM if present
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $rawHeaders = fgetcsv($handle);
        if (! $rawHeaders) {
            fclose($handle);

            return ['imported' => 0, 'failed' => 1, 'errors' => [['row' => 1, 'messages' => ['CSV file is empty.']]]];
        }

        $headers = array_map(fn ($h) => strtolower(trim(str_replace(' ', '_', (string) $h))), $rawHeaders);
        $missing = array_diff(['make', 'model', 'year', 'price', 'condition'], $headers);
        if (! empty($missing)) {
            fclose($handle);

            return [
                'imported' => 0,
                'failed' => 1,
                'errors' => [['row' => 1, 'messages' => ['Missing required columns: ' . implode(', ', $missing)]]],
            ];
        }

        $imported = 0;
        $errors = [];
        $rowNum = 1;

        while (($values = fgetcsv($handle)) !== false) {
            $rowNum++;

            if (count(array_filter($values, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $values = array_pad($values, count($headers), '');
            $row = array_combine($headers, array_slice($values, 0, count($headers)));

            // Normalize condition shorthand
            $rawCondition = strtolower(trim((string) ($row['condition'] ?? '')));
            $conditionMap = [
                'new' => 'new',
                'brand new' => 'new',
                'brand_new' => 'new',
                'foreign used' => 'foreign_used',
                'foreign_used' => 'foreign_used',
                'tokunbo' => 'foreign_used',
                'nigerian used' => 'nigerian_used',
                'nigerian_used' => 'nigerian_used',
                'local used' => 'nigerian_used',
            ];
            $condition = $conditionMap[$rawCondition] ?? $rawCondition;

            $data = [
                'make' => trim((string) ($row['make'] ?? '')),
                'model' => trim((string) ($row['model'] ?? '')),
                'variant' => trim((string) ($row['variant'] ?? '')) ?: null,
                'title' => trim((string) ($row['title'] ?? '')),
                'year' => trim((string) ($row['year'] ?? '')),
                'price' => preg_replace('/[^\d]/', '', (string) ($row['price'] ?? '')),
                'mileage' => preg_replace('/[^\d]/', '', (string) ($row['mileage'] ?? '')) ?: null,
                'condition' => $condition,
                'body_type' => trim((string) ($row['body_type'] ?? '')) ?: null,
                'fuel_type' => trim((string) ($row['fuel_type'] ?? '')) ?: null,
                'transmission' => trim((string) ($row['transmission'] ?? '')) ?: null,
                'engine' => trim((string) ($row['engine'] ?? '')) ?: null,
                'drivetrain' => trim((string) ($row['drivetrain'] ?? '')) ?: null,
                'exterior_color' => trim((string) ($row['exterior_color'] ?? '')) ?: null,
                'interior_color' => trim((string) ($row['interior_color'] ?? '')) ?: null,
                'vin' => trim((string) ($row['vin'] ?? '')) ?: null,
                'description' => trim((string) ($row['description'] ?? '')) ?: null,
                'status' => strtolower(trim((string) ($row['status'] ?? 'available'))) ?: 'available',
            ];

            $validator = Validator::make($data, [
                'make' => 'required|string|max:100',
                'model' => 'required|string|max:120',
                'year' => 'required|integer|min:1950|max:' . (date('Y') + 2),
                'price' => 'required|integer|min:1',
                'mileage' => 'nullable|integer|min:0',
                'condition' => 'required|in:' . implode(',', CarCondition::values()),
                'status' => 'required|in:' . implode(',', CarStatus::values()),
            ]);

            if ($validator->fails()) {
                $errors[] = [
                    'row' => $rowNum,
                    'messages' => $validator->errors()->all(),
                ];

                continue;
            }

            try {
                DB::transaction(function () use ($data, $row) {
                    $make = Make::firstOrCreate(
                        ['slug' => Str::slug($data['make'])],
                        ['name' => $data['make']]
                    );

                    $model = CarModel::firstOrCreate(
                        ['make_id' => $make->id, 'slug' => Str::slug($data['model'])],
                        ['name' => $data['model']]
                    );

                    $title = $data['title'] !== ''
                        ? $data['title']
                        : trim("{$data['year']} {$make->name} {$model->name} " . ($data['variant'] ?? ''));

                    $featuresRaw = trim((string) ($row['features'] ?? ''));
                    $features = $featuresRaw !== ''
                        ? array_values(array_filter(array_map('trim', preg_split('/[|,]/', $featuresRaw))))
                        : [];

                    $isFeatured = filter_var($row['is_featured'] ?? false, FILTER_VALIDATE_BOOLEAN);

                    $car = Car::create([
                        'make_id' => $make->id,
                        'car_model_id' => $model->id,
                        'title' => $title,
                        'slug' => Car::generateUniqueSlug($title),
                        'variant' => $data['variant'],
                        'year' => (int) $data['year'],
                        'price' => (int) $data['price'],
                        'mileage' => $data['mileage'] !== null ? (int) $data['mileage'] : null,
                        'condition' => $data['condition'],
                        'body_type' => $data['body_type'],
                        'fuel_type' => $data['fuel_type'],
                        'transmission' => $data['transmission'],
                        'engine' => $data['engine'],
                        'drivetrain' => $data['drivetrain'],
                        'exterior_color' => $data['exterior_color'],
                        'interior_color' => $data['interior_color'],
                        'vin' => $data['vin'],
                        'description' => $data['description'],
                        'features' => $features,
                        'status' => $data['status'],
                        'is_featured' => $isFeatured,
                    ]);

                    $imageUrlsRaw = trim((string) ($row['image_urls'] ?? ''));
                    if ($imageUrlsRaw !== '') {
                        $urls = array_values(array_filter(array_map('trim', explode('|', $imageUrlsRaw))));
                        foreach ($urls as $index => $url) {
                            CarImage::create([
                                'car_id' => $car->id,
                                'path' => $url,
                                'alt' => $title,
                                'sort_order' => $index,
                                'is_primary' => $index === 0,
                            ]);
                        }
                    }
                });

                $imported++;
            } catch (\Throwable $e) {
                $errors[] = [
                    'row' => $rowNum,
                    'messages' => ['Database error: ' . $e->getMessage()],
                ];
            }
        }

        fclose($handle);

        return [
            'imported' => $imported,
            'failed' => count($errors),
            'errors' => $errors,
        ];
    }
}
