<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\GeneralProductImporter;
use App\Services\QikInkImporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class ProductUploadController extends Controller
{
    protected $qikinkImporter;

    protected $generalImporter;

    public function __construct(QikInkImporter $qikinkImporter, GeneralProductImporter $generalImporter)
    {
        $this->qikinkImporter = $qikinkImporter;
        $this->generalImporter = $generalImporter;
    }

    public function index()
    {
        return view('admin.products.upload');
    }

    public function downloadSampleGeneral()
    {
        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename=sample_general.csv',
            'Pragma' => 'no-cache',
        ];

        // Comprehensive list of columns based on user request
        $columns = [
            'Product name',
            'Item name',
            'Category',
            'Short description',
            'Long description',
            'Brand name',
            'Attribute Size',
            'Attribute Color',
            'Selling price',
            'Label price',
            'Purchase Price',
            'SKU',
            'Stock per sku',
            'Minimum order',
            'Maximum order',
            'Product tag',
            'Seo keyword',
            'Seo title',
            'Seo description',
            'Show in store',
            'Package weight',
            'Package width',
            'Package height',
            'Package length',
            'On sale batch',
            'Qualified for return',
            'Product type',
            'HSN',
            'Tax On Product',
        ];

        $callback = function () use ($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            fputcsv($file, [
                'Cool Hoodie',
                'Cool Hoodie Item',
                'Men,Winter',
                'Best hoodie',
                'Very long desc...',
                'DopeBrand',
                'L',
                'Red',
                '1500',
                '2000',
                '1000',
                'HOOD-RED-L',
                '50',
                '1',
                '10',
                'hoodie,winter',
                'hoodie seo',
                'Seo Title',
                'Desc...',
                'Yes',
                '0.5',
                '10',
                '10',
                '10',
                'No',
                'Yes',
                'Hoodie',
                '6101',
                '12%',
            ]);
            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }

    public function downloadSampleQikink()
    {
        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename=sample_qikink.csv',
            'Pragma' => 'no-cache',
        ];

        $columns = ['Item name', 'Variant', 'Product SKU', 'Design SKU', 'Store SKU', 'Purchase Price', 'Selling price', 'Product price'];

        $callback = function () use ($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            fputcsv($file, ['Dope T-Shirt', 'Black - S', 'PROD-123', 'DES-123', 'SKU-BLK-S', '350', '999', '1299']);
            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }

    public function store(Request $request)
    {
        $request->strictValidate([
            'file' => 'required|file|mimes:csv,txt|max:51200',
            'type' => 'required|string|max:255|in:qikink,general',
        ]);

        $file = $request->file('file');
        $handle = fopen($file->getPathname(), 'r');
        $header = $handle ? fgetcsv($handle) : false;

        if (!is_array($header) || empty(array_filter($header, fn ($h) => trim((string) $h) !== ''))) {
            if ($handle) {
                fclose($handle);
            }

            return redirect()
                ->route('admin.upload', ['tab' => $request->type])
                ->withErrors(['error' => 'CSV file is empty or missing a valid header row.'])
                ->withInput();
        }

        // Strip UTF-8 BOM and trim header names
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $header = array_map(fn ($h) => trim((string) $h), $header);

        $count = 0;
        $rowNumber = 1; // Start from 1 (header row is 0)
        $importer = ($request->type === 'general') ? $this->generalImporter : $this->qikinkImporter;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++; // Increment for each data row

            // Skip blank lines
            if ($row === [null] || empty(array_filter($row, fn ($v) => trim((string) $v) !== ''))) {
                continue;
            }

            // Basic check to avoid index errors on incomplete lines
            if (count($row) < count($header)) {
                continue;
            }

            // Ensure row matches header length for combination
            $row = array_slice($row, 0, count($header));

            $data = array_combine($header, $row);

            try {
                $importer->importRow($data, $rowNumber);
                $count++;
            } catch (\Exception $e) {
                fclose($handle);

                return redirect()
                    ->route('admin.upload', ['tab' => $request->type])
                    ->withErrors(['error' => 'Row '.$rowNumber.': '.$e->getMessage()])
                    ->withInput();
            }
        }

        fclose($handle);

        return redirect()->route('admin.upload', ['tab' => $request->type])->with('success', "Imported {$count} items successfully via {$request->type} mode!");
    }
}
