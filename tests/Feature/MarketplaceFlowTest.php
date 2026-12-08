<?php

namespace Tests\Feature;

use App\Models\AdminActivityLog;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderComplaint;
use App\Models\PaymentWebhookLog;
use App\Models\PayoutRequest;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopOrder;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MarketplaceFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'vendor']);
        Role::firstOrCreate(['name' => 'customer']);
    }

    public function test_public_home_shop_and_product_pages_render(): void
    {
        $vendor = User::factory()->create();
        $vendor->assignRole('vendor');

        $shop = Shop::create([
            'user_id' => $vendor->id,
            'name' => 'Dapur Nusantara',
            'slug' => 'dapur-nusantara',
            'city' => 'Medan',
            'status' => 'active',
        ]);

        $category = Category::create([
            'name' => 'Makanan Berat',
            'slug' => 'makanan-berat',
        ]);

        $product = Product::create([
            'shop_id' => $shop->id,
            'category_id' => $category->id,
            'name' => 'Nasi Rendang Spesial',
            'slug' => 'nasi-rendang-spesial',
            'description' => 'Rendang empuk khas padang.',
            'price' => 35000,
            'stock' => 10,
            'weight' => 400,
            'weight_unit' => 'gram',
            'is_active' => true,
        ]);

        $this->get('/')->assertOk()->assertSee('Nasi Rendang Spesial');
        $this->get('/shops/' . $shop->slug)->assertOk()->assertSee('Dapur Nusantara');
        $this->get('/products/' . $product->slug)->assertOk()->assertSee('Beli sekarang');
    }

    public function test_checkout_decrements_stock_and_expired_webhook_restores_stock_idempotently(): void
    {
        config(['services.midtrans.server_key' => 'test-server-key']);

        $vendor = User::factory()->create();
        $vendor->assignRole('vendor');

        $shop = Shop::create([
            'user_id' => $vendor->id,
            'name' => 'Warung Kopi',
            'slug' => 'warung-kopi',
            'city' => 'Bandung',
            'status' => 'active',
        ]);

        $category = Category::create([
            'name' => 'Minuman',
            'slug' => 'minuman',
        ]);

        $product = Product::create([
            'shop_id' => $shop->id,
            'category_id' => $category->id,
            'name' => 'Es Kopi Susu',
            'slug' => 'es-kopi-susu',
            'description' => 'Kopi susu gula aren.',
            'price' => 25000,
            'stock' => 10,
            'weight' => 250,
            'weight_unit' => 'ml',
            'is_active' => true,
        ]);

        $customer = User::factory()->create();
        $customer->assignRole('customer');

        Cart::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        $this->actingAs($customer)->post('/checkout', [
            'recipient_name' => 'Budi',
            'recipient_phone' => '08123456789',
            'shipping_province' => 'Sumatera Utara',
            'shipping_city' => 'Medan',
            'shipping_district' => 'Medan Tuntungan',
            'shipping_village' => 'Mangga',
            'shipping_postal_code' => '20141',
            'shipping_address' => 'Jl. Merdeka No. 1',
            'payment_method' => 'bank_transfer',
            'payment_channel' => 'bca',
        ])->assertRedirect();

        $product->refresh();
        $this->assertSame(7, $product->stock);

        $order = Order::firstOrFail();
        $gross = (string) (int) $order->grand_total . '.00';
        $statusCode = '202';

        // Signature salah wajib ditolak 403
        $this->postJson('/webhooks/midtrans', [
            'order_id' => $order->invoice_number,
            'status_code' => $statusCode,
            'gross_amount' => $gross,
            'transaction_status' => 'expire',
            'transaction_id' => 'tx-123',
            'signature_key' => 'invalid-signature',
        ])->assertStatus(403);

        $validSig = hash('sha512', $order->invoice_number . $statusCode . $gross . 'test-server-key');

        // Webhook expire pertama mengembalikan stok
        $this->postJson('/webhooks/midtrans', [
            'order_id' => $order->invoice_number,
            'status_code' => $statusCode,
            'gross_amount' => $gross,
            'transaction_status' => 'expire',
            'transaction_id' => 'tx-123',
            'signature_key' => $validSig,
        ])->assertOk();

        $this->assertSame(10, $product->fresh()->stock);
        $this->assertSame('expired', $order->fresh()->payment_status);

        // Webhook yang sama kedua kali harus idempoten (stok tidak bertambah ganda)
        $this->postJson('/webhooks/midtrans', [
            'order_id' => $order->invoice_number,
            'status_code' => $statusCode,
            'gross_amount' => $gross,
            'transaction_status' => 'expire',
            'transaction_id' => 'tx-123',
            'signature_key' => $validSig,
        ])->assertOk()->assertJson(['idempotent' => true]);

        $this->assertSame(10, $product->fresh()->stock);
        $this->assertSame(1, PaymentWebhookLog::where('order_id', $order->id)->where('signature_valid', true)->count());
    }

    public function test_commission_and_seller_balance_are_settled_on_receive_and_admin_actions_are_logged(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $vendor = User::factory()->create();
        $vendor->assignRole('vendor');

        $shop = Shop::create([
            'user_id' => $vendor->id,
            'name' => 'Toko Kue',
            'slug' => 'toko-kue',
            'city' => 'Jakarta',
            'status' => 'active',
            'balance' => 0,
        ]);

        $category = Category::create([
            'name' => 'Roti',
            'slug' => 'roti',
            'commission_rate' => 10,
        ]);

        $product = Product::create([
            'shop_id' => $shop->id,
            'category_id' => $category->id,
            'name' => 'Roti Cokelat',
            'slug' => 'roti-cokelat',
            'description' => 'Roti lembut.',
            'price' => 100000,
            'stock' => 5,
            'weight' => 300,
            'weight_unit' => 'gram',
            'is_active' => true,
        ]);

        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $order = Order::create([
            'user_id' => $customer->id,
            'invoice_number' => 'INV-TEST-001',
            'recipient_name' => 'Sari',
            'recipient_phone' => '0812000000',
            'shipping_city' => 'Jakarta',
            'shipping_address' => 'Jl. Sudirman',
            'total_price' => 100000,
            'shipping_cost' => 15000,
            'service_fee' => 2000,
            'grand_total' => 117000,
            'payment_method' => 'midtrans',
            'payment_channel' => 'bca',
            'payment_status' => 'paid',
        ]);

        $shopOrder = ShopOrder::create([
            'order_id' => $order->id,
            'shop_id' => $shop->id,
            'sub_invoice' => 'SUB-TEST-001',
            'subtotal' => 100000,
            'shipping_cost' => 15000,
            'status' => 'shipped',
        ]);

        $shopOrder->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 100000,
            'quantity' => 1,
            'subtotal' => 100000,
        ]);

        // Pelanggan menerima pesanan -> komisi 10% (10.000), seller balance = (100.000 - 10.000) + 15.000 = 105.000
        $this->actingAs($customer)->patch('/orders/shop/' . $shopOrder->id . '/receive')->assertRedirect();

        $shopOrder->refresh();
        $shop->refresh();

        $this->assertSame('delivered', $shopOrder->status);
        $this->assertSame(10000, $shopOrder->commission_amount);
        $this->assertSame(105000, $shopOrder->seller_earnings);
        $this->assertSame(105000, $shop->balance);

        // Pelanggan tidak bisa mengakses rute sensitif admin
        $this->actingAs($customer)->patch('/admin/users/' . $vendor->id . '/toggle-block')->assertForbidden();

        // Admin blokir dan buka blokir akun dicatat di log aktivitas
        $this->actingAs($admin)->patch('/admin/users/' . $vendor->id . '/toggle-block')->assertRedirect();
        $this->assertTrue($vendor->fresh()->is_blocked);
        $this->assertDatabaseHas('admin_activity_logs', [
            'admin_id' => $admin->id,
            'action' => 'user_blocked',
            'target_id' => $vendor->id,
        ]);

        // Admin menyetujui pencairan dana
        $payout = PayoutRequest::create([
            'shop_id' => $shop->id,
            'user_id' => $vendor->id,
            'amount' => 50000,
            'bank_name' => 'bca',
            'account_number' => '1234567890',
            'account_name' => 'Toko Kue',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->patch('/admin/payouts/' . $payout->id . '/approve')->assertRedirect();
        $this->assertSame('approved', $payout->fresh()->status);
        $this->assertSame(55000, $shop->fresh()->balance);

        // Admin mengunjungi semua halaman menu utama
        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/shops')->assertOk();
        $this->actingAs($admin)->get('/admin/products')->assertOk();
        $this->actingAs($admin)->get('/admin/categories')->assertOk();
        $this->actingAs($admin)->get('/admin/orders')->assertOk();
        $this->actingAs($admin)->get('/admin/shipments')->assertOk();
        $this->actingAs($admin)->get('/admin/commissions')->assertOk();
        $this->actingAs($admin)->get('/admin/payouts')->assertOk();
        $this->actingAs($admin)->get('/admin/complaints')->assertOk();
        $this->actingAs($admin)->get('/admin/promotions')->assertOk();
        $this->actingAs($admin)->get('/admin/reports')->assertOk();

        $this->assertGreaterThanOrEqual(2, AdminActivityLog::count());
    }
}
