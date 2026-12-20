<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CarCsvImporter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CarImportController extends Controller
{
    public function index()
    {
        return Inertia::render('Auth/Cars/Import', [
            'columns' => CarCsvImporter::COLUMNS,
            'report' => session('import_report'),
        ]);
    }

    public function template(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="klg-autos-inventory-template.csv"',
        ];

        $sampleRow = [
            'Toyota',
            'Camry',
            'XLE',
            '2021 Toyota Camry XLE',
            '2021',
            '26500000',
            '42000',
            'foreign_used',
            'Sedan',
            'Petrol',
            'Automatic',
            '2.5L 4-Cylinder',
            'FWD',
            'Black',
            'Beige Leather',
            '',
            'Clean foreign used 2021 Toyota Camry XLE.',
            'Leather Seats|Sunroof|Reverse Camera|Apple CarPlay',
            'available',
            'false',
            '',
        ];

        return response()->stream(function () use ($sampleRow) {
            $out = fopen('php://output', 'wb');
            fputcsv($out, CarCsvImporter::COLUMNS);
            fputcsv($out, $sampleRow);
            fclose($out);
        }, 200, $headers);
    }

    public function store(Request $request, CarCsvImporter $importer)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        $report = $importer->import($request->file('file')->getRealPath());

        $message = "Import finished: {$report['imported']} imported, {$report['failed']} failed.";

        return redirect()->route('admin.cars.import')
            ->with($report['imported'] > 0 ? 'success' : 'warning', $message)
            ->with('import_report', $report);
    }
}
