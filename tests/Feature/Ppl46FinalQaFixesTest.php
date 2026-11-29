<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShippingLocation;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Database\Seeders\SalesHistorySeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Regresi perbaikan temuan QA Testing Akhir (PPL-46 / WBS PPL 42):
 * TC-02, TC-04, TC-06, TC-14, TC-16, TC-25, dan pembersihan sidebar Owner.
 */
class Ppl46FinalQaFixesTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'name'     => 'Farrel',
            'email'    => 'owner1@gmail.com',
            'telepon'  => '081234567890',
            'password' => Hash::make('password123'),
            'role'     => 'admin',
        ]);

        $this->customer = User::create([
            'name'     => 'Akun Baru',
            'email'    => 'akunbaru@gmail.com',
            'telepon'  => '081999888777',
            'password' => Hash::make('password123'),
            'role'     => 'pelanggan',
        ]);
    }

    private function createFakePng(string $name = 'avatar.png'): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    /**
     * TC-02: Landing Page sinkron dinamis dengan lokasi lapak aktif & jam operasional dari Owner.
     */
    public function test_landing_page_syncs_with_active_lapak_location_and_hours(): void
    {
        $loc = ShippingLocation::create([
            'nama_lokasi' => 'Lapak Alun-Alun Timur',
            'alamat'      => 'Jl. Majapahit No. 99, Kota Mojokerto',
            'latitude'    => -7.471200,
            'longitude'   => 112.435100,
            'aktif'       => true,
        ]);

        Setting::updateOrCreate(['key' => 'lokasi_pengiriman_aktif_id'], ['value' => (string) $loc->id]);
        Setting::updateOrCreate(['key' => 'status_lapak'], ['value' => 'buka']);
        Setting::updateOrCreate(['key' => 'jam_buka'], ['value' => '00:00']);
        Setting::updateOrCreate(['key' => 'jam_tutup'], ['value' => '23:59']);

        $res = $this->get('/');
        $res->assertStatus(200)
            ->assertSee('Lapak Alun-Alun Timur')
            ->assertSee('Jl. Majapahit No. 99, Kota Mojokerto')
            ->assertSee('00:00 - 23:59 WIB')
            ->assertDontSee('Jl. Benteng Pancasila (Benpas)');
    }

    /**
     * TC-04: Akun pelanggan baru tidak menampilkan alamat dummy / varian favorit hardcoded,
     * dapat edit profil lengkap + upload & hapus foto profil, dan katalog tidak memiliki toggle Delivery/Self Pickup.
     */
    public function test_new_customer_profile_is_empty_and_supports_full_edit_and_avatar_delete(): void
    {
        Storage::fake('public');

        $profileRes = $this->actingAs($this->customer)->get('/profil-pelanggan');
        $profileRes->assertStatus(200)
            ->assertSee('Belum ada alamat pengiriman tersimpan')
            ->assertSee('Belum ada pesanan selesai')
            ->assertDontSee('Titik Temu (Gula Aren)')
            ->assertDontSee('Jl. Hayam Wuruk No. 42');

        // Edit nama, email, telepon, password, dan foto profil
        $this->actingAs($this->customer)->put('/profil-pelanggan', [
            'name'                  => 'Akun Baru Edited',
            'email'                 => 'edited@gmail.com',
            'telepon'               => '085611122233',
            'password'              => 'newsecret123',
            'password_confirmation' => 'newsecret123',
            'foto_profil'           => $this->createFakePng('cust.png'),
        ])->assertRedirect(route('profile'));

        $this->customer->refresh();
        $this->assertSame('Akun Baru Edited', $this->customer->name);
        $this->assertSame('edited@gmail.com', $this->customer->email);
        $this->assertSame('085611122233', $this->customer->telepon);
        $this->assertTrue(Hash::check('newsecret123', $this->customer->password));

        $avatarPath = Setting::where('key', 'user_avatar_' . $this->customer->id)->value('value');
        $this->assertNotEmpty($avatarPath);
        Storage::disk('public')->assertExists($avatarPath);

        // Hapus foto profil kembali ke inisial huruf depan
        $this->actingAs($this->customer)->delete('/profil-pelanggan/foto')->assertRedirect(route('profile'));
        $this->assertNull(Setting::where('key', 'user_avatar_' . $this->customer->id)->value('value'));
        Storage::disk('public')->assertMissing($avatarPath);

        // Katalog tidak lagi menampilkan toggle Delivery / Self Pickup
        $catalogRes = $this->actingAs($this->customer)->get('/katalog');
        $catalogRes->assertStatus(200)
            ->assertDontSee('id="btn-delivery"', false)
            ->assertDontSee('id="btn-pickup"', false);
    }

    /**
     * TC-06: Profil Owner dapat edit nama, email, nomor HP, password, upload & hapus foto profil.
     */
    public function test_owner_profile_supports_full_edit_and_avatar_delete(): void
    {
        Storage::fake('public');

        $this->actingAs($this->owner)->put('/owner/profil', [
            'name'                  => 'Farrel Owner Pro',
            'email'                 => 'farrel.owner@gmail.com',
            'telepon'               => '085710885120',
            'password'              => 'ownerpass123',
            'password_confirmation' => 'ownerpass123',
            'foto_profil'           => $this->createFakePng('owner.png'),
        ])->assertRedirect();

        $this->owner->refresh();
        $this->assertSame('Farrel Owner Pro', $this->owner->name);
        $this->assertSame('farrel.owner@gmail.com', $this->owner->email);
        $this->assertSame('085710885120', $this->owner->telepon);
        $this->assertTrue(Hash::check('ownerpass123', $this->owner->password));

        $avatarPath = Setting::where('key', 'user_avatar_' . $this->owner->id)->value('value');
        $this->assertNotEmpty($avatarPath);
        Storage::disk('public')->assertExists($avatarPath);

        $this->actingAs($this->owner)->delete('/owner/profil/foto')->assertRedirect();
        $this->assertNull(Setting::where('key', 'user_avatar_' . $this->owner->id)->value('value'));
        Storage::disk('public')->assertMissing($avatarPath);
    }

    /**
     * TC-14: Setelah SalesHistorySeeder dijalankan, kode pesanan pertama hari ini selalu mulai dari 0001,
     * dan tombol cetak/unduh nota hanya aktif ketika status pesanan adalah selesai.
     */
    public function test_first_order_code_today_starts_at_0001_and_nota_print_only_enabled_when_selesai(): void
    {
        $this->seed([UserSeeder::class, ProductSeeder::class, SalesHistorySeeder::class]);

        $expectedFirstToday = 'KTT-' . now()->format('Ymd') . '-0001';
        $this->assertSame($expectedFirstToday, Order::generateOrderCode());

        // Pesanan belum selesai (diproses) -> tombol cetak/unduh nota terkunci
        $diprosesOrder = Order::factory()->create([
            'user_id'          => $this->customer->id,
            'kode'             => $expectedFirstToday,
            'status'           => 'diproses',
            'metode_pemenuhan' => 'pengiriman',
            'sumber_transaksi' => 'online',
        ]);

        $this->actingAs($this->customer)->get(route('orders.nota', $diprosesOrder->kode))
            ->assertStatus(200)
            ->assertSee('Cetak &amp; Unduh Nota Belum Tersedia', false)
            ->assertDontSee('id="btn-download-pdf-bottom"', false);

        // Pesanan selesai -> tombol cetak/unduh PDF & PNG aktif (memakai direct Canvas 2D tanpa html2canvas/oklch crash)
        $diprosesOrder->update(['status' => 'selesai']);
        $this->actingAs($this->customer)->get(route('orders.nota', $diprosesOrder->kode))
            ->assertStatus(200)
            ->assertSee('id="btn-download-pdf-bottom"', false)
            ->assertSee('Unduh File PDF')
            ->assertSee('Unduh Gambar (PNG)')
            ->assertSee('Cetak Nota')
            ->assertSee('buildDigitalReceiptCanvas', false)
            ->assertSee(".from(canvas, 'canvas')", false);
    }

    /**
     * TC-16: Riwayat pesanan menampilkan badge metode pemenuhan (Ambil di Lapak / Pesan Antar)
     * dan tombol Batalkan Pesanan untuk pesanan menunggu_pembayaran yang belum kedaluwarsa.
     */
    public function test_riwayat_pesanan_shows_fulfillment_badges_and_cancel_button(): void
    {
        $product = Product::create([
            'nama'      => 'Titik Hitam',
            'rasa'      => 'Americano',
            'harga'     => 8000,
            'stok'      => 10,
            'komposisi' => 'Kopi',
            'deskripsi' => 'Kopi hitam',
            'keawetan'  => '5 hari',
            'aktif'     => true,
        ]);

        $pickupOrder = Order::factory()->create([
            'user_id'          => $this->customer->id,
            'kode'             => 'KTT-' . now()->format('Ymd') . '-0001',
            'status'           => 'menunggu_pembayaran',
            'metode_pemenuhan' => 'ambil_sendiri',
            'sumber_transaksi' => 'online',
        ]);

        Payment::create([
            'order_id'          => $pickupOrder->id,
            'metode_pembayaran' => 'midtrans',
            'status'            => 'pending',
            'jumlah'            => $pickupOrder->total,
            'kedaluwarsa_pada'  => now()->addMinutes(10),
        ]);

        OrderItem::create([
            'order_id'     => $pickupOrder->id,
            'product_id'   => $product->id,
            'nama_produk'  => $product->nama,
            'jumlah'       => 1,
            'harga_satuan' => 8000,
            'subtotal'     => 8000,
        ]);

        $riwayatRes = $this->actingAs($this->customer)->get('/riwayat-pesanan');
        $riwayatRes->assertStatus(200)
            ->assertSee('Ambil di Lapak')
            ->assertSee('openCancelOrderModal')
            ->assertSee('Batalkan');

        // Halaman tracking & QRIS juga menyediakan tombol Batalkan Pesanan
        $this->actingAs($this->customer)->get(route('tracking.detail', $pickupOrder->kode))
            ->assertStatus(200)
            ->assertSee('Batalkan Pesanan');
    }

    /**
     * Sidebar Owner tidak lagi memiliki menu duplikat 'Pesanan' menuju dashboard.
     */
    public function test_owner_sidebar_removes_duplicate_pesanan_menu(): void
    {
        $res = $this->actingAs($this->owner)->get('/owner/dashboard');
        $res->assertStatus(200)
            ->assertDontSee("<span>Pesanan</span>", false);
    }
}
