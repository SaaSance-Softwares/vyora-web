<?php

namespace Tests\Feature;

use App\Exports\CustomersExport;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\SearchQuery;
use App\Models\Sku;
use App\Models\User;
use App\Support\CsvHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class CsvImportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_helper_neutralizes_formula_prefixes_and_preserves_safe_values(): void
    {
        $this->assertSame("'=SUM(A1:A2)", CsvHelper::sanitizeCell('=SUM(A1:A2)'));
        $this->assertSame("'+cmd|'/C calc'!A0", CsvHelper::sanitizeCell("+cmd|'/C calc'!A0"));
        $this->assertSame("'-1+1", CsvHelper::sanitizeCell('-1+1'));
        $this->assertSame("'@SUM(1,1)", CsvHelper::sanitizeCell('@SUM(1,1)'));
        $this->assertSame("'\t=1+1", CsvHelper::sanitizeCell("\t=1+1"));
        $this->assertSame("'\r=1+1", CsvHelper::sanitizeCell("\r=1+1"));
        $this->assertSame("'  =1+1", CsvHelper::sanitizeCell('  =1+1'));

        $this->assertSame('Alex', CsvHelper::sanitizeCell('Alex'));
        $this->assertSame('-42.50', CsvHelper::sanitizeCell('-42.50'));
        $this->assertSame(123, CsvHelper::sanitizeCell(123));
        $this->assertNull(CsvHelper::sanitizeCell(null));
    }

    public function test_admin_csv_exports_neutralize_formula_injection(): void
    {
        $admin = User::factory()->create([
            'role' => 'administrator',
            'has_consented_to_terms' => true,
        ]);

        $customer = User::factory()->create([
            'role' => 'user',
            'name' => '=CMD("calc")',
            'email' => 'safe@example.com',
        ]);

        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'ORD-CSV-1',
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'cod',
            'total_amount' => 500,
            'placed_from_city' => '+1+1',
            'coupon_code' => '-@SUM(1,1)',
        ]);

        ReturnRequest::create([
            'uuid' => (string) Str::uuid(),
            'order_id' => $order->id,
            'user_id' => $customer->id,
            'type' => 'return',
            'status' => 'requested',
            'reason' => '=HYPERLINK("http://evil.test","Click")',
        ]);

        SearchQuery::create([
            'query' => '=1+1',
            'count' => 5,
            'results_count' => 0,
        ]);

        NewsletterSubscriber::create([
            'email' => '@evil.com',
            'ip_address' => '127.0.0.1',
            'status' => 'subscribed',
        ]);

        $product = Product::create([
            'name' => '=IMPORTXML("http://evil.test","//a")',
            'slug' => 'evil-prod-'.uniqid(),
            'is_active' => true,
        ]);
        Sku::create([
            'product_id' => $product->id,
            'code' => '+SKU-1',
            'price' => 500,
            'stock' => 2,
        ]);

        // 1. Orders CSV
        $ordersRes = $this->actingAs($admin)->get('/occ/orders?export=csv');
        $ordersRes->assertOk();
        $ordersCsv = $ordersRes->streamedContent();
        $this->assertStringContainsString("'=CMD(\"\"calc\"\")", $ordersCsv);
        $this->assertStringContainsString("'+1+1", $ordersCsv);
        $this->assertStringContainsString("'-@SUM(1,1)", $ordersCsv);

        // 2. Returns CSV
        $returnsRes = $this->actingAs($admin)->get('/occ/returns?export=csv');
        $returnsRes->assertOk();
        $returnsCsv = $returnsRes->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK(\"\"http://evil.test\"\",\"\"Click\"\")", $returnsCsv);

        // 3. Search Queries CSV
        $sqRes = $this->actingAs($admin)->post('/occ/online-store/marketing/search-queries/export');
        $sqRes->assertOk();
        $this->assertStringContainsString("'=1+1", $sqRes->streamedContent());

        // 4. Newsletter CSV
        $newsRes = $this->actingAs($admin)->get('/occ/newsletter-subscribers/export');
        $newsRes->assertOk();
        $this->assertStringContainsString("'@evil.com", $newsRes->streamedContent());

        // 5. Products CSV
        $prodRes = $this->actingAs($admin)->get('/occ/products/export');
        $prodRes->assertOk();
        $prodCsv = $prodRes->streamedContent();
        $this->assertStringContainsString("'=IMPORTXML", $prodCsv);
        $this->assertStringContainsString("'+SKU-1", $prodCsv);

        // 6. CustomersExport map()
        $export = new CustomersExport();
        $customer->orders_sum_total_amount = -50.00;
        $mapped = $export->map($customer->load('addresses'));
        $this->assertSame("'=CMD(\"calc\")", $mapped[1]);
        $this->assertSame(-50.00, $mapped[7]);
    }

    public function test_product_csv_import_handles_empty_file_and_utf8_bom_cleanly(): void
    {
        $admin = User::factory()->create([
            'role' => 'administrator',
            'has_consented_to_terms' => true,
        ]);

        // 1. Empty CSV file should redirect with error instead of throwing 500 TypeError
        $emptyFile = UploadedFile::fake()->createWithContent('empty.csv', '');
        $emptyRes = $this->actingAs($admin)->post('/occ/upload', [
            'file' => $emptyFile,
            'type' => 'general',
        ]);
        $emptyRes->assertRedirect('/occ/upload?tab=general');
        $emptyRes->assertSessionHasErrors(['error']);

        // 2. UTF-8 BOM + valid header + trailing blank line
        $bomCsv = "\xEF\xBB\xBFProduct name,Variant,Product SKU,Design SKU,SKU,Purchase Price,Selling price,Label price\n"
            . "BOM Tee,Black - M,PROD-BOM-1,DES-BOM-1,SKU-BOM-M,200,500,799\n"
            . "\n";
        $bomFile = UploadedFile::fake()->createWithContent('bom.csv', $bomCsv);
        $bomRes = $this->actingAs($admin)->post('/occ/upload', [
            'file' => $bomFile,
            'type' => 'general',
        ]);
        $bomRes->assertRedirect('/occ/upload?tab=general');
        $bomRes->assertSessionHas('success');
        $this->assertDatabaseHas('products', ['name' => 'BOM Tee']);
        $this->assertDatabaseHas('skus', ['code' => 'SKU-BOM-M']);
    }
}
