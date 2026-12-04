<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductWholesaleTier;
use App\Models\Store;
use App\Models\StoreOperator;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        // 1. Akun Uji Tiap Role
        $admin = User::updateOrCreate(
            ['email' => 'admin@kriyadesa.test'],
            [
                'name' => 'Bendahara & Admin BUMDes',
                'phone' => '081100000001',
                'password' => $password,
                'role' => 'admin_bumdes',
                'email_verified_at' => now(),
            ]
        );

        $warehouseStaff = User::updateOrCreate(
            ['email' => 'gudang@kriyadesa.test'],
            [
                'name' => 'Staf Gudang BUMDes',
                'phone' => '081100000002',
                'password' => $password,
                'role' => 'warehouse_staff',
                'email_verified_at' => now(),
            ]
        );

        $pakBudi = User::updateOrCreate(
            ['email' => 'budi@kriyadesa.test'],
            [
                'name' => 'Pak Budi Santoso',
                'phone' => '081100000003',
                'password' => $password,
                'role' => 'seller',
                'email_verified_at' => now(),
            ]
        );

        $buMelati = User::updateOrCreate(
            ['email' => 'melati@kriyadesa.test'],
            [
                'name' => 'Ibu Melati Kusuma',
                'phone' => '081100000004',
                'password' => $password,
                'role' => 'seller',
                'email_verified_at' => now(),
            ]
        );

        $pembeli = User::updateOrCreate(
            ['email' => 'pembeli@kriyadesa.test'],
            [
                'name' => 'Rina Pembeli',
                'phone' => '081100000005',
                'password' => $password,
                'role' => 'buyer',
                'email_verified_at' => now(),
            ]
        );

        // Alamat pengiriman default untuk pembeli@kriyadesa.test
        UserAddress::updateOrCreate(
            ['user_id' => $pembeli->id, 'is_default' => true],
            [
                'recipient_name' => 'Rina Pembeli',
                'phone' => '081100000005',
                'city_id' => 444,
                'city_name' => 'Surabaya',
                'full_address' => 'Jl. Dharmahusada Indah No. 42, Kec. Mulyorejo',
                'postal_code' => '60115',
            ]
        );

        // 2. Lapak Pengrajin
        $lapakBudi = Store::updateOrCreate(
            ['slug' => 'lapak-pak-budi'],
            [
                'owner_user_id' => $pakBudi->id,
                'name' => 'Lapak Pak Budi',
                'craftsman_bio' => 'Pengrajin gerabah generasi ketiga spesialis guci hias besar, anglo tradisional, dan peralatan dapur tanah liat bakar kayu.',
                'hamlet_address' => 'Dusun Krajan RT 02 / RW 01, Sentra Gerabah Desa',
                'bank_name' => 'BRI',
                'bank_account_number' => '0051-01-023456-50-1',
                'bank_account_holder' => 'Budi Santoso',
                'status' => 'active',
            ]
        );

        $sanggarMelati = Store::updateOrCreate(
            ['slug' => 'sanggar-melati'],
            [
                'owner_user_id' => $buMelati->id,
                'name' => 'Sanggar Melati',
                'craftsman_bio' => 'Sanggar kriya gerabah modern spesialis pot terakota estetik, mangkuk glasir food-grade, dan suvenir pernikahan custom.',
                'hamlet_address' => 'Dusun Karanganyar RT 04 / RW 02, Sentra Gerabah Desa',
                'bank_name' => 'BCA',
                'bank_account_number' => '8220912345',
                'bank_account_holder' => 'Melati Kusuma',
                'status' => 'active',
            ]
        );

        // Operator Pendamping: gudang@kriyadesa.test mendampingi Lapak Pak Budi
        StoreOperator::updateOrCreate(
            [
                'store_id' => $lapakBudi->id,
                'operator_user_id' => $warehouseStaff->id,
            ],
            [
                'can_manage_products' => true,
                'can_manage_orders' => true,
                'can_chat' => true,
            ]
        );

        // 3. Kategori Awal
        $catPot = Category::updateOrCreate(['slug' => 'pot-media-tanam'], ['name' => 'Pot & Media Tanam']);
        $catDapur = Category::updateOrCreate(['slug' => 'peralatan-dapur'], ['name' => 'Peralatan Dapur']);
        $catGuci = Category::updateOrCreate(['slug' => 'guci-dekorasi'], ['name' => 'Guci & Dekorasi']);
        $catSuvenir = Category::updateOrCreate(['slug' => 'suvenir-grosir'], ['name' => 'Suvenir & Grosir']);

        // 4. Produk Awal (10 Produk Lintas Lapak)
        $products = [
            [
                'store_id' => $lapakBudi->id,
                'category_id' => $catGuci->id,
                'name' => 'Guci Terakota Ukir Klasik 60cm',
                'description' => 'Guci hias berukuran besar dengan ukiran motif sulur tangan khas desa. Dibakar selama 18 jam menggunakan kayu jati sehingga kuat dan berkarakter hangat.',
                'price' => 385000,
                'stock' => 6,
                'availability_type' => 'ready_stock',
                'preorder_days' => null,
                'finishing_type' => 'Terakota Polos',
                'weight_gram' => 8500,
                'length_cm' => 38,
                'width_cm' => 38,
                'height_cm' => 60,
                'requires_wooden_crate' => true,
                'max_items_per_crate' => 1,
                'wooden_crate_fee' => 45000,
                'svg_shape' => 'guci',
                'tiers' => [
                    ['min_qty' => 3, 'max_qty' => null, 'unit_price' => 350000],
                ],
            ],
            [
                'store_id' => $lapakBudi->id,
                'category_id' => $catDapur->id,
                'name' => 'Kendi Air Minum Tradisional Leher Panjang',
                'description' => 'Kendi tanah liat alami yang menjaga air minum tetap sejuk tanpa kulkas. Aman tanpa bahan kimia.',
                'price' => 65000,
                'stock' => 24,
                'availability_type' => 'ready_stock',
                'preorder_days' => null,
                'finishing_type' => 'Bakar Halus',
                'weight_gram' => 1400,
                'length_cm' => 18,
                'width_cm' => 18,
                'height_cm' => 28,
                'requires_wooden_crate' => true,
                'max_items_per_crate' => 4,
                'wooden_crate_fee' => 25000,
                'svg_shape' => 'kendi',
                'tiers' => [
                    ['min_qty' => 5, 'max_qty' => 11, 'unit_price' => 58000],
                    ['min_qty' => 12, 'max_qty' => null, 'unit_price' => 52000],
                ],
            ],
            [
                'store_id' => $lapakBudi->id,
                'category_id' => $catDapur->id,
                'name' => 'Anglo Tungku Arang Tanah Liat Tebal',
                'description' => 'Tungku arang gerabah berketebalan 2,5 cm tahan panas tinggi untuk memasak gudeg, wedang, atau sate.',
                'price' => 95000,
                'stock' => 15,
                'availability_type' => 'ready_stock',
                'preorder_days' => null,
                'finishing_type' => 'Bakar Hitam',
                'weight_gram' => 3800,
                'length_cm' => 26,
                'width_cm' => 26,
                'height_cm' => 24,
                'requires_wooden_crate' => true,
                'max_items_per_crate' => 2,
                'wooden_crate_fee' => 30000,
                'svg_shape' => 'anglo',
                'tiers' => [
                    ['min_qty' => 4, 'max_qty' => null, 'unit_price' => 85000],
                ],
            ],
            [
                'store_id' => $lapakBudi->id,
                'category_id' => $catGuci->id,
                'name' => 'Gentong Hias Taman Jumbo 75cm (Custom PO)',
                'description' => 'Gentong taman berukuran ekstra besar untuk lobi hotel, villa, atau taman rumah. Diproduksi sesuai pesanan.',
                'price' => 550000,
                'stock' => 0,
                'availability_type' => 'pre_order',
                'preorder_days' => 10,
                'finishing_type' => 'Terakota Polos',
                'weight_gram' => 14000,
                'length_cm' => 48,
                'width_cm' => 48,
                'height_cm' => 75,
                'requires_wooden_crate' => true,
                'max_items_per_crate' => 1,
                'wooden_crate_fee' => 60000,
                'svg_shape' => 'guci',
                'tiers' => [],
            ],
            [
                'store_id' => $lapakBudi->id,
                'category_id' => $catDapur->id,
                'name' => 'Cobek & Ulekan Tanah Liat Bakar Hitam',
                'description' => 'Cobek sambal tradisional diameter 22 cm dengan tekstur halus tidak berpasir, cocok untuk usaha kuliner.',
                'price' => 38000,
                'stock' => 40,
                'availability_type' => 'ready_stock',
                'preorder_days' => null,
                'finishing_type' => 'Bakar Hitam',
                'weight_gram' => 950,
                'length_cm' => 22,
                'width_cm' => 22,
                'height_cm' => 7,
                'requires_wooden_crate' => false,
                'max_items_per_crate' => 10,
                'wooden_crate_fee' => 20000,
                'svg_shape' => 'cobek',
                'tiers' => [
                    ['min_qty' => 10, 'max_qty' => 29, 'unit_price' => 33000],
                    ['min_qty' => 30, 'max_qty' => null, 'unit_price' => 29000],
                ],
            ],
            [
                'store_id' => $sanggarMelati->id,
                'category_id' => $catPot->id,
                'name' => 'Pot Terakota Silinder Minimalis 25cm',
                'description' => 'Pot berpori alami untuk sirkulasi udara akar tanaman hias Monstera, Kaktus, atau Ficus. Sudah dilengkapi lubang drainase.',
                'price' => 78000,
                'stock' => 30,
                'availability_type' => 'ready_stock',
                'preorder_days' => null,
                'finishing_type' => 'Terakota Polos',
                'weight_gram' => 2200,
                'length_cm' => 25,
                'width_cm' => 25,
                'height_cm' => 24,
                'requires_wooden_crate' => true,
                'max_items_per_crate' => 4,
                'wooden_crate_fee' => 25000,
                'svg_shape' => 'pot',
                'tiers' => [
                    ['min_qty' => 6, 'max_qty' => 19, 'unit_price' => 69000],
                    ['min_qty' => 20, 'max_qty' => null, 'unit_price' => 62000],
                ],
            ],
            [
                'store_id' => $sanggarMelati->id,
                'category_id' => $catPot->id,
                'name' => 'Pot Bonsai Oval Glasir Cokelat (PO)',
                'description' => 'Pot bonsai ceper dengan lapisan glasir mengilap tahan cuaca luar ruangan.',
                'price' => 145000,
                'stock' => 0,
                'availability_type' => 'pre_order',
                'preorder_days' => 7,
                'finishing_type' => 'Glasir',
                'weight_gram' => 2900,
                'length_cm' => 34,
                'width_cm' => 24,
                'height_cm' => 11,
                'requires_wooden_crate' => true,
                'max_items_per_crate' => 3,
                'wooden_crate_fee' => 28000,
                'svg_shape' => 'pot',
                'tiers' => [
                    ['min_qty' => 5, 'max_qty' => null, 'unit_price' => 128000],
                ],
            ],
            [
                'store_id' => $sanggarMelati->id,
                'category_id' => $catSuvenir->id,
                'name' => 'Suvenir Pot Mini Kaktus & Lilin (Grosir)',
                'description' => 'Pot gerabah mungil diameter 7 cm untuk suvenir pernikahan, seminar desa, atau media kaktus mini.',
                'price' => 9500,
                'stock' => 250,
                'availability_type' => 'ready_stock',
                'preorder_days' => null,
                'finishing_type' => 'Terakota Polos',
                'weight_gram' => 140,
                'length_cm' => 8,
                'width_cm' => 8,
                'height_cm' => 7,
                'requires_wooden_crate' => true,
                'max_items_per_crate' => 20,
                'wooden_crate_fee' => 20000,
                'svg_shape' => 'suvenir',
                'tiers' => [
                    ['min_qty' => 20, 'max_qty' => 99, 'unit_price' => 7500],
                    ['min_qty' => 100, 'max_qty' => null, 'unit_price' => 6000],
                ],
            ],
            [
                'store_id' => $sanggarMelati->id,
                'category_id' => $catDapur->id,
                'name' => 'Set Cangkir & Teko Gerabah Glasir Rustic',
                'description' => 'Satu set teko teh 800ml dan 2 cangkir dengan glasir food-grade bebas timbal.',
                'price' => 165000,
                'stock' => 12,
                'availability_type' => 'ready_stock',
                'preorder_days' => null,
                'finishing_type' => 'Glasir',
                'weight_gram' => 1600,
                'length_cm' => 26,
                'width_cm' => 20,
                'height_cm' => 18,
                'requires_wooden_crate' => true,
                'max_items_per_crate' => 2,
                'wooden_crate_fee' => 25000,
                'svg_shape' => 'kendi',
                'tiers' => [
                    ['min_qty' => 5, 'max_qty' => null, 'unit_price' => 148000],
                ],
            ],
            [
                'store_id' => $sanggarMelati->id,
                'category_id' => $catSuvenir->id,
                'name' => 'Celengan Kendi Mini Custom Nama (PO Grosir)',
                'description' => 'Suvenir celengan tanah liat mini lengkap dengan sablon/ukir nama acara.',
                'price' => 15000,
                'stock' => 0,
                'availability_type' => 'pre_order',
                'preorder_days' => 5,
                'finishing_type' => 'Glasir',
                'weight_gram' => 220,
                'length_cm' => 10,
                'width_cm' => 10,
                'height_cm' => 12,
                'requires_wooden_crate' => true,
                'max_items_per_crate' => 20,
                'wooden_crate_fee' => 22000,
                'svg_shape' => 'suvenir',
                'tiers' => [
                    ['min_qty' => 20, 'max_qty' => 49, 'unit_price' => 12500],
                    ['min_qty' => 50, 'max_qty' => null, 'unit_price' => 10500],
                ],
            ],
        ];

        foreach ($products as $index => $item) {
            $slug = Str::slug($item['name']);
            $svgPath = $this->generatePotterySvg($slug, $item['svg_shape'], $item['name']);

            $product = Product::updateOrCreate(
                ['slug' => $slug],
                [
                    'store_id' => $item['store_id'],
                    'category_id' => $item['category_id'],
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'stock' => $item['stock'],
                    'availability_type' => $item['availability_type'],
                    'preorder_days' => $item['preorder_days'],
                    'finishing_type' => $item['finishing_type'],
                    'weight_gram' => $item['weight_gram'],
                    'length_cm' => $item['length_cm'],
                    'width_cm' => $item['width_cm'],
                    'height_cm' => $item['height_cm'],
                    'requires_wooden_crate' => $item['requires_wooden_crate'],
                    'max_items_per_crate' => $item['max_items_per_crate'],
                    'wooden_crate_fee' => $item['wooden_crate_fee'],
                    'is_active' => true,
                ]
            );

            ProductImage::updateOrCreate(
                ['product_id' => $product->id, 'is_primary' => true],
                [
                    'image_url' => $svgPath,
                    'sort_order' => 1,
                ]
            );

            $product->wholesaleTiers()->delete();
            foreach ($item['tiers'] as $tier) {
                ProductWholesaleTier::create([
                    'product_id' => $product->id,
                    'min_qty' => $tier['min_qty'],
                    'max_qty' => $tier['max_qty'],
                    'unit_price' => $tier['unit_price'],
                ]);
            }
        }
    }

    private function generatePotterySvg(string $slug, string $shape, string $title): string
    {
        $filename = "seed/products/{$slug}.svg";

        $shapeArtwork = match ($shape) {
            'guci' => '
                <ellipse cx="200" cy="330" rx="68" ry="14" fill="#D9CFC3"/>
                <path d="M168 95 C160 120, 125 155, 125 225 C125 288, 155 322, 200 322 C245 322, 275 288, 275 225 C275 155, 240 120, 232 95 Z" fill="url(#terakota)"/>
                <ellipse cx="200" cy="94" rx="34" ry="10" fill="#963D24"/>
                <ellipse cx="200" cy="94" rx="24" ry="6" fill="#5D2414"/>
                <path d="M138 198 Q200 220 262 198" stroke="#F4E6D8" stroke-width="3" fill="none" opacity="0.7"/>
                <path d="M132 232 Q200 256 268 232" stroke="#7E321D" stroke-width="3" fill="none" opacity="0.5"/>
            ',
            'pot' => '
                <ellipse cx="200" cy="316" rx="78" ry="14" fill="#D9CFC3"/>
                <path d="M122 145 L278 145 L254 310 L146 310 Z" fill="url(#terakota)"/>
                <rect x="114" y="128" width="172" height="24" rx="8" fill="#A3452A"/>
                <ellipse cx="200" cy="128" rx="86" ry="12" fill="#963D24"/>
                <ellipse cx="200" cy="128" rx="70" ry="8" fill="#5E493C"/>
            ',
            'kendi' => '
                <ellipse cx="200" cy="322" rx="64" ry="12" fill="#D9CFC3"/>
                <ellipse cx="200" cy="245" rx="74" ry="70" fill="url(#terakota)"/>
                <path d="M180 112 L220 112 L216 185 L184 185 Z" fill="#B85032"/>
                <ellipse cx="200" cy="112" rx="24" ry="8" fill="#963D24"/>
                <path d="M258 210 L292 178 L286 196 L262 225 Z" fill="#963D24"/>
            ',
            'anglo' => '
                <ellipse cx="200" cy="320" rx="76" ry="13" fill="#D9CFC3"/>
                <path d="M126 160 L274 160 L256 312 L144 312 Z" fill="url(#darkclay)"/>
                <ellipse cx="200" cy="160" rx="74" ry="14" fill="#4A3F39"/>
                <rect x="172" y="226" width="56" height="58" rx="10" fill="#26211D"/>
                <circle cx="152" cy="195" r="7" fill="#B85032"/>
                <circle cx="248" cy="195" r="7" fill="#B85032"/>
            ',
            'cobek' => '
                <ellipse cx="200" cy="272" rx="105" ry="20" fill="#D9CFC3"/>
                <path d="M98 208 Q200 296 302 208 L290 250 Q200 315 110 250 Z" fill="url(#darkclay)"/>
                <ellipse cx="200" cy="208" rx="102" ry="30" fill="#5B4F47"/>
                <ellipse cx="200" cy="208" rx="86" ry="22" fill="#3D342E"/>
                <path d="M225 186 L280 156 C290 152, 298 164, 286 172 L236 202 Z" fill="#4E423A"/>
            ',
            default => '
                <ellipse cx="145" cy="296" rx="42" ry="10" fill="#D9CFC3"/>
                <ellipse cx="248" cy="296" rx="42" ry="10" fill="#D9CFC3"/>
                <path d="M108 188 L182 188 L170 292 L120 292 Z" fill="url(#terakota)"/>
                <rect x="102" y="176" width="86" height="16" rx="5" fill="#963D24"/>
                <path d="M210 188 L284 188 L272 292 L222 292 Z" fill="url(#terakota)"/>
                <rect x="204" y="176" width="86" height="16" rx="5" fill="#963D24"/>
            ',
        };

        $safeTitle = htmlspecialchars(Str::limit($title, 34), ENT_QUOTES, 'UTF-8');

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400" width="400" height="400">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0%" stop-color="#FAF7F2"/>
      <stop offset="100%" stop-color="#EFE5D8"/>
    </linearGradient>
    <linearGradient id="terakota" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#D16B4B"/>
      <stop offset="55%" stop-color="#B85032"/>
      <stop offset="100%" stop-color="#8A341C"/>
    </linearGradient>
    <linearGradient id="darkclay" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#6B5F57"/>
      <stop offset="100%" stop-color="#352E2A"/>
    </linearGradient>
  </defs>
  <rect width="400" height="400" fill="url(#bg)"/>
  <circle cx="200" cy="195" r="140" fill="#FFFFFF" opacity="0.55"/>
  {$shapeArtwork}
  <text x="200" y="372" text-anchor="middle" font-family="sans-serif" font-size="13" font-weight="600" fill="#6E655F">{$safeTitle}</text>
</svg>
SVG;

        Storage::disk('public')->put($filename, $svg);

        return 'storage/' . $filename;
    }
}
