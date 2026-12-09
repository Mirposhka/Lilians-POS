<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Member;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PosWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::create([
            'company_name' => 'Lilians POS',
            'address' => '123 Main Street',
            'phone' => '081234779987',
            'receipt_type' => 1,
            'discount' => 10,
            'logo_path' => '/img/logo.png',
            'member_card_path' => '/img/member.png',
        ]);
    }

    public function test_public_registration_is_disabled_and_roles_are_enforced(): void
    {
        $this->get('/register')->assertNotFound();

        $unassigned = User::factory()->create(['role' => 0]);
        $this->actingAs($unassigned)->get('/dashboard')->assertForbidden();
        $this->actingAs($unassigned)->get('/pos/new')->assertForbidden();

        $cashier = User::factory()->create(['role' => 2]);
        $this->actingAs($cashier)->get('/dashboard')->assertOk();
        $this->actingAs($cashier)->get('/categories')->assertRedirect('/dashboard');
        $this->actingAs($cashier)->getJson('/categories/data')->assertForbidden();
    }

    public function test_purchase_and_sale_workflows_enforce_stock_and_server_totals(): void
    {
        $admin = User::factory()->create(['role' => 1]);
        $category = Category::create(['name' => 'Beverages']);
        $supplier = Supplier::create(['name' => 'Acme Supply', 'phone' => '555-0100']);
        $member = Member::create(['code' => '00001', 'name' => 'Jane Doe', 'phone' => '555-0199']);

        $product = Product::create([
            'category_id' => $category->id,
            'code' => 'P000001',
            'name' => 'Sparkling Water',
            'purchase_price' => 50,
            'selling_price' => 100,
            'discount' => 0,
            'stock' => 2,
        ]);

        // Purchase adds 5 units (total 7)
        $this->actingAs($admin)->get(route('purchases.create', $supplier->id))
            ->assertRedirect(route('purchase_details.index'));

        $purchaseId = session('purchase_id');
        $this->actingAs($admin)->postJson(route('purchase_details.store'), [
            'purchase_id' => $purchaseId,
            'product_code' => 'P000001',
        ])->assertOk();

        $detailId = \App\Models\PurchaseDetail::first()->id;
        $this->actingAs($admin)->putJson(route('purchase_details.update', $detailId), [
            'quantity' => 5,
        ])->assertOk();

        $this->actingAs($admin)->post(route('purchases.store'), [
            'purchase_id' => $purchaseId,
            'discount' => 10,
        ])->assertRedirect(route('purchases.index'));

        $this->assertEquals(7, $product->fresh()->stock);
        $this->assertEquals(225, Purchase::find($purchaseId)->paid_amount);
        $this->assertNull(session('purchase_id'));

        // Sale deducts 3 units with 10% member discount -> 270 payable (client tampering ignored)
        $this->actingAs($admin)->get(route('pos.new'))
            ->assertRedirect(route('pos.index'));

        $saleId = session('sale_id');
        $this->actingAs($admin)->postJson(route('pos.store'), [
            'sale_id' => $saleId,
            'product_id' => $product->id,
        ])->assertOk();

        $saleDetailId = \App\Models\SaleDetail::first()->id;

        // Oversell rejected
        $this->actingAs($admin)->putJson(route('pos.update', $saleDetailId), [
            'quantity' => 10,
        ])->assertStatus(422);

        $this->actingAs($admin)->putJson(route('pos.update', $saleDetailId), [
            'quantity' => 3,
        ])->assertOk();

        // Tampered total_pay = 1 ignored; received_amount = 300 succeeds and stores 270 total_pay
        $this->actingAs($admin)->post(route('pos.save'), [
            'sale_id' => $saleId,
            'member_id' => $member->id,
            'total_pay' => 1,
            'received_amount' => 300,
        ])->assertRedirect(route('pos.complete'));

        $sale = Sale::find($saleId);
        $this->assertEquals('completed', $sale->status);
        $this->assertEquals(270, $sale->total_pay);
        $this->assertEquals(4, $product->fresh()->stock);
        $this->assertNull(session('sale_id'));

        // Replay of completed sale cannot re-deduct stock
        $this->actingAs($admin)->post(route('pos.save'), [
            'sale_id' => $saleId,
            'received_amount' => 300,
        ])->assertSessionHasErrors('sale');
        $this->assertEquals(4, $product->fresh()->stock);

        // Cannot delete product with transaction history
        $this->actingAs($admin)->deleteJson(route('products.destroy', $product->id))
            ->assertStatus(422);

        // Expense + Report calculation
        Expense::create(['description' => 'Electricity', 'amount' => 25]);
        $today = now()->toDateString();
        $reportResponse = $this->actingAs($admin)->getJson(route('reports.data', [$today, $today]));
        $reportResponse->assertOk();
    }

    public function test_settings_rejects_non_image_upload(): void
    {
        $admin = User::factory()->create(['role' => 1]);
        $fakePhp = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');

        $this->actingAs($admin)->postJson(route('settings.update'), [
            'company_name' => 'Lilians POS',
            'phone' => '081234',
            'address' => '123 Main',
            'discount' => 5,
            'receipt_type' => 1,
            'logo_path' => $fakePhp,
        ])->assertStatus(422);
    }

    public function test_all_admin_and_cashier_pages_render_without_errors(): void
    {
        $this->get('/login')->assertOk();

        $admin = User::factory()->create(['role' => 1]);
        $this->actingAs($admin);

        foreach ([
            '/dashboard',
            '/categories',
            '/products',
            '/members',
            '/suppliers',
            '/expenses',
            '/purchases',
            '/sales',
            '/pos/complete',
            '/reports',
            '/users',
            '/settings',
            '/profile',
        ] as $uri) {
            $this->get($uri)->assertOk();
        }
        $this->followingRedirects()->get('/pos')->assertOk();

        $cashier = User::factory()->create(['role' => 2]);
        $this->actingAs($cashier)->get('/dashboard')->assertOk();
        $this->actingAs($cashier)->followingRedirects()->get('/pos')->assertOk();
    }

    public function test_draft_cancellation_and_receipt_reprint_authorization(): void
    {
        $admin = User::factory()->create(['role' => 1]);
        $cashierA = User::factory()->create(['role' => 2]);
        $cashierB = User::factory()->create(['role' => 2]);

        $category = Category::create(['name' => 'Snacks']);
        $supplier = Supplier::create(['name' => 'Best Wholesale', 'phone' => '555-0123']);
        $product = Product::create([
            'category_id' => $category->id,
            'code' => 'P000010',
            'name' => 'Trail Mix',
            'purchase_price' => 20,
            'selling_price' => 40,
            'discount' => 0,
            'stock' => 3,
        ]);

        // Cancel purchase draft
        $this->actingAs($admin)->get(route('purchases.create', $supplier->id));
        $purchaseId = session('purchase_id');
        $this->actingAs($admin)->delete(route('purchase_details.cancel'))
            ->assertRedirect(route('purchases.index'));
        $this->assertNull(Purchase::find($purchaseId));
        $this->assertNull(session('purchase_id'));

        // Cancel sale draft
        $this->actingAs($cashierA)->get(route('pos.new'));
        $draftSaleId = session('sale_id');
        $this->actingAs($cashierA)->delete(route('pos.cancel'))
            ->assertRedirect(route('dashboard'));
        $this->assertNull(Sale::find($draftSaleId));
        $this->assertNull(session('sale_id'));

        // Completed sale by Cashier A -> printable by Cashier A & Admin, forbidden for Cashier B
        $completedSale = Sale::create([
            'user_id' => $cashierA->id,
            'total_items' => 1,
            'total_price' => 40,
            'discount' => 0,
            'total_pay' => 40,
            'received_amount' => 50,
            'status' => 'completed',
        ]);
        \App\Models\SaleDetail::create([
            'sale_id' => $completedSale->id,
            'product_id' => $product->id,
            'selling_price' => 40,
            'quantity' => 1,
            'discount' => 0,
            'subtotal' => 40,
        ]);

        $this->actingAs($cashierA)->get(route('pos.receipt', ['sale_id' => $completedSale->id]))->assertOk();
        $this->actingAs($admin)->get(route('pos.receipt', ['sale_id' => $completedSale->id]))->assertOk();
        $this->actingAs($cashierB)->get(route('pos.receipt', ['sale_id' => $completedSale->id]))->assertForbidden();

        // Dashboards render low-stock alerts, peso currency, and no footer/sidebar status clutter
        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Trail Mix')
            ->assertSee('₱')
            ->assertDontSee('main-footer')
            ->assertDontSee('>Online<', false);
        $this->actingAs($cashierA)->get('/dashboard')
            ->assertOk()
            ->assertSee('Your Sales Today')
            ->assertSee('₱');
    }
}
