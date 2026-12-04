# SPEC.md — KriyaDesa (Marketplace Gerabah BUMDes)

Dokumen ini merupakan spesifikasi teknis dan aturan bisnis utama (*Single Source of Truth*) untuk pengembangan aplikasi web **KriyaDesa**, sebuah platform *e-commerce* multi-lapak tingkat desa (*Single-Village Multi-Vendor*) yang dikelola oleh BUMDes untuk memasarkan produk kerajinan gerabah.

---

## 1. Ringkasan Proyek & Arsitektur Bisnis

* **Nama Platform:** KriyaDesa — Sentra Gerabah BUMDes
* **Model Bisnis:** **1 BUMDes — Banyak Lapak — Khusus Gerabah** (*Single-Village Multi-Vendor*).
  * **BUMDes (Pengelola Platform & Fulfillment Hub):** Bertindak sebagai Super Admin pemilik platform, pemegang rekening penampungan sementara (*escrow* manual), sekaligus pusat operasional gudang (*Quality Control* fisik, pembuatan peti kayu, dan titik asal pengiriman tunggal).
  * **Pengrajin / Sanggar Desa (Seller):** Mitra penjual warga desa setempat yang memiliki etalase lapak mandiri, katalog produk, rating ulasan, dan laporan omzet masing-masing.
  * **Admin Bantu Kelola Lapak (Co-Managed Storefront):** Staf BUMDes dapat ditugaskan sebagai operator pendamping (`store_operators`) untuk membantu pengrajin senior mengunggah produk, memproses pesanan, dan membalas pesan pembeli, namun **tidak memiliki akses** mengubah informasi rekening bank pencairan dana.

---

## 2. Tech Stack & Lingkungan Pengembangan

* **Backend Framework:** Laravel 11.x (PHP 8.2+)
* **Frontend Stack:** Laravel Blade + Tailwind CSS + Alpine.js
* **Autentikasi:** Laravel Breeze (Session-based authentication dengan kustomisasi middleware role)
* **Database:** MySQL / MariaDB (via XAMPP)
* **Web Server:** Apache (XAMPP dengan konfigurasi VirtualHost `http://bumdes-gerabah.test` mengarah ke folder `/public`)
* **Storage Aset:** Local Public Disk (`php artisan storage:link`) untuk foto gerabah, foto QC gudang, video *unboxing* komplain, dan bukti transfer pencairan.
* **Payment Gateway:** Duitku API v2 Inquiry (**Direct QRIS** yang dirender langsung di halaman website menggunakan `qrcode.js`).

---

## 3. Panduan Desain UI/UX & Palet Warna

Antarmuka mengusung konsep **Terakota & Kriya Desa** yang hangat, bersih, dan *mobile-first*:

| Peran Warna | Nama Warna | Kode Hex | Class Tailwind CSS | Penggunaan Utama |
| :--- | :--- | :--- | :--- | :--- |
| **Primary** | Terakota Bakar | `#B85032` | `bg-[#B85032] text-[#B85032]` | Tombol aksi utama (*Beli*, *Checkout*, *Bayar*), harga produk, tab aktif. |
| **Primary Hover** | Tanah Basah | `#963D24` | `hover:bg-[#963D24]` | State *hover* pada tombol aksi utama. |
| **Background** | Krem Kapur | `#FAF7F2` | `bg-[#FAF7F2]` | Latar dasar seluruh halaman aplikasi. |
| **Surface / Card** | Putih Gading | `#FFFFFF` | `bg-white border-[#E8DFD5]` | Kartu produk, *navbar*, modal, dan kontainer keranjang belanja. |
| **Border / Divider** | Krem Pasir | `#E8DFD5` | `border-[#E8DFD5]` | Garis tepi kartu, pemisah bagian, dan *input field*. |
| **Text Primary** | Arang Tungku | `#26211D` | `text-[#26211D]` | Tajuk halaman, judul produk, nama lapak, dan teks utama. |
| **Text Secondary** | Abu Tanah | `#6E655F` | `text-[#6E655F]` | Metadata dimensi, berat, bio pengrajin, dan subjudul. |
| **Badge Ready** | Hijau Daun | `#2E6F40` | `bg-[#EBF5EE] text-[#2E6F40]` | Penanda status produk `Ready Stock` dan pembayaran lunas. |
| **Badge PO / Crate** | Amber Tungku | `#B45309` | `bg-[#FEF3C7] text-[#B45309]` | Penanda status `Pre-Order` dan peringatan `Wajib Packing Kayu`. |

---

## 4. Aktor, Role & Hak Akses (RBAC)

Kolom `users.role` membagi hak akses ke dalam 4 peran utama:

1. **`buyer` (Pembeli):**
   * Menjelajahi katalog lintas lapak, filter kategori fungsi (*Peralatan Dapur*, *Pot & Media Tanam*, *Guci & Dekorasi*, *Suvenir & Grosir*), status ketersediaan, dan jenis finishing.
   * Mengelola keranjang belanja multi-lapak, melakukan checkout gabungan via Direct QRIS, melacak resi per lapak, mengonfirmasi penerimaan barang, memberikan ulasan bergambar, atau mengajukan komplain barang pecah (wajib unggah video *unboxing*).
2. **`seller` (Pemilik Lapak / Pengrajin):**
   * Mendaftarkan lapak baru, mengatur bio sanggar dan rekening bank pencairan dana, mengelola katalog produk gerabah beserta harga grosir bertingkat, menerima pesanan masuk, memperbarui progres produksi (PO), serta menandai barang telah disetor ke Gudang BUMDes.
3. **`warehouse_staff` (Staf Gudang BUMDes):**
   * Mengakses panel antrean barang yang telah disetor pengrajin ke gudang, melakukan pemeriksaan fisik (*Quality Control*), mengunggah **foto bukti QC sebelum dipeti kayu**, dan menginput nomor resi ekspedisi fisik.
4. **`admin_bumdes` (Super Admin & Bendahara BUMDes):**
   * Memverifikasi pengajuan lapak pengrajin baru, menugaskan operator pendamping (`store_operators`) untuk membantu lapak pengrajin senior, menengahi komplain barang pecah (membandingkan foto QC gudang dengan video *unboxing* pembeli), serta memproses pencairan dana manual (`paid_out`) beserta unggah bukti transfer/kwitansi.

*(Catatan Operator: User dengan role `admin_bumdes` atau `warehouse_staff` yang terdaftar pada tabel `store_operators` dapat masuk ke Seller Center milik lapak tertentu dengan indikator banner **"Mode Operator BUMDes"**, namun form rekening bank pada pengaturan lapak dikunci `readonly`).*

---

## 5. Aturan Bisnis Inti & Rumus Kalkulasi

### A. Kalkulasi Biaya & Berat Packing Kayu (`ShippingCalcService`)
Setiap produk memiliki kapasitas maksimal unit per peti (`max_items_per_crate`, default `1`) dan tarif per peti (`wooden_crate_fee`). Satu peti kayu menambah berat kemasan sebesar **`1.500 gram` (1,5 kg)**.

```php
// 1. Hitung jumlah peti kayu yang dibutuhkan untuk baris item ini
$crateCount = $useWoodenCrate
    ? (int) ceil($quantity / max(1, $product->max_items_per_crate))
    : 0;

$itemCrateCost = $crateCount * $product->wooden_crate_fee;

// 2. Hitung berat aktual vs berat volumetrik total (pembagi kargo 6000)
$actualWeightTotal     = $product->weight_gram * $quantity;
$volumetricWeightTotal = (($product->length_cm * $product->width_cm * $product->height_cm * $quantity) / 6000) * 1000;
$crateWoodWeightTotal  = $crateCount * 1500;

$itemChargeableWeightGram = max($actualWeightTotal, $volumetricWeightTotal) + $crateWoodWeightTotal;

// 3. Total berat per sub_order (dibulatkan ke atas per 1.000 gram / 1 kg)
$subOrderTotalGram = collect($subOrderItems)->sum('chargeable_weight_gram');
$billedWeightKg    = (int) ceil($subOrderTotalGram / 1000);
```

* **Ongkos Kirim (`shipping_cost`):** Dihitung dari satu titik asal tetap (**Gudang BUMDes**) menuju `city_id` alamat pembeli berdasarkan `billedWeightKg` dikalikan tarif zona/kurir yang dipilih.

### B. Harga Grosir Bertingkat (`product_wholesale_tiers`)
Saat menghitung harga satuan di keranjang dan checkout, sistem memeriksa apakah `quantity` memenuhi rentang `min_qty` (dan `max_qty` jika tidak `null`) pada tabel `product_wholesale_tiers`. Jika cocok, gunakan `unit_price` grosir; jika tidak, gunakan `products.price` normal.

### C. Waktu Pemotongan Stok (`stock`)
* **Saat Checkout (`unpaid`):** Sistem memvalidasi bahwa `products.stock >= quantity`, namun **belum mengurangi** nilai `stock` di database (mencegah stok terkunci permanen jika transaksi kedaluwarsa di lingkungan XAMPP tanpa *cron job*).
* **Saat Webhook Duitku Lunas (`paid`):** Di dalam `DB::transaction()` menggunakan `Product::where('id', ...)->lockForUpdate()`, sistem mengurangi `stock` sejumlah `quantity` untuk produk bertipe `ready_stock`.

### D. Pembagian Keuangan, Komisi BUMDes & Escrow Manual
Komisi BUMDes (`platform_fee_percent`, default `5.00%`) **hanya memotong harga bersih produk (`subtotal_product`)**. Biaya ongkos kirim dan peti kayu tetap berada di kas operasional BUMDes untuk membayar ekspedisi dan bahan kayu di gudang.

```php
$platformFeeAmount = round($subtotalProduct * ($platformFeePercent / 100));
$netSellerAmount   = $subtotalProduct - $platformFeeAmount;
// Dana tetap di rekening BUMDes = $platformFeeAmount + $shippingCost + $woodenCrateCost
```

* Sistem **tidak menggunakan** dompet digital (`store_wallets`) maupun pengajuan *withdraw* mandiri.
* Pencairan dana dilacak melalui kolom `sub_orders.payout_status` (`held` $\rightarrow$ `ready_to_payout` $\rightarrow$ `paid_out`) dan dibayarkan langsung oleh Admin BUMDes ke rekening pengrajin (atau tunai di kantor BUMDes) dengan melampirkan `payout_proof_url`.

---

## 6. Integrasi Payment Gateway Duitku (Direct QRIS)

1. **Checkout & Pembuatan Invoice (`CheckoutSplitService` + `DuitkuService`):**
   * Pembeli memilih item dari satu atau beberapa lapak di keranjang, menentukan alamat tujuan, serta memilih kurir per lapak.
   * Backend membuat **1 record `parent_orders`** (menyimpan `grand_total`) dan **`N` record `sub_orders`** (satu per lapak yang dibeli).
   * Backend memanggil endpoint Duitku Inquiry API v2:
     * Sandbox: `https://sandbox.duitku.com/webapi/api/merchant/v2/inquiry`
     * Parameter: `merchantCode`, `paymentAmount` (`grand_total`), `merchantOrderId` (`parent_orders.invoice_number`), `paymentMethod` (`"SP"` / kode channel QRIS aktif), `callbackUrl`, `returnUrl`, dan `signature = md5($merchantCode . $merchantOrderId . $paymentAmount . $apiKey)`.
   * Simpan respons `reference` dan `qrString` ke tabel `payments`, lalu redirect pembeli ke halaman internal `/orders/{invoice_number}/pay`.

2. **Tampilan Halaman Direct QRIS (`buyer/payment-qris.blade.php`):**
   * Merender `payments.qr_string` menjadi gambar QR Code langsung di halaman menggunakan `qrcode.js` lengkap dengan logo QRIS, rincian tagihan, dan *countdown timer* kedaluwarsa.
   * Menggunakan *polling* Alpine.js setiap 4 detik ke `GET /orders/{invoice_number}/status` untuk otomatis mengalihkan pembeli ke halaman *Pesanan Saya* begitu status berubah menjadi `paid`.
   * **Mode Demo Presentasi (`APP_ENV=local`):** Menyediakan tombol simulasi *"Simulasikan Callback Lunas Duitku"* yang memicu logika pelunasan yang sama dengan *webhook* untuk mengantisipasi kendala jaringan saat presentasi offline.

3. **Webhook Callback (`POST /api/duitku/callback`):**
   * Rute dikecualikan dari middleware CSRF di `bootstrap/app.php`.
   * Verifikasi signature: `$expectedSignature = md5($merchantCode . $amount . $merchantOrderId . $apiKey)`.
   * Jika valid dan `$resultCode === '00'`:
     * Ubah `payments.result_code = '00'` dan `paid_at = now()`.
     * Ubah `parent_orders.payment_status = 'paid'`.
     * Ubah seluruh `sub_orders.status` terkait menjadi `'paid_waiting_seller'` (dengan `payout_status = 'held'`).
     * Potong stok produk `ready_stock`.

---

## 7. State Machine Status Pesanan (`sub_orders`)

| `sub_orders.status` | Pemicu Transisi | Aktor | Status Keuangan (`payout_status`) |
| :--- | :--- | :--- | :--- |
| `unpaid` | Pembeli membuat checkout | Buyer | `held` |
| `paid_waiting_seller` | Callback Duitku sukses (`00`) | Sistem / Webhook | `held` |
| `in_production` | Penjual menerima pesanan & mulai produksi (PO) / menyiapkan barang | Seller / Operator | `held` |
| `at_warehouse_packing` | Barang disetor ke Gudang BUMDes; staf gudang unggah foto QC & peti kayu | Warehouse Staff | `held` |
| `shipped` | Staf gudang menginput nomor resi ekspedisi (`tracking_number`) | Warehouse Staff | `held` |
| `disputed` | Pembeli mengajukan komplain pecah + video *unboxing* | Buyer | `held` (Dibekukan) |
| `completed` | Pembeli menekan **Pesanan Diterima** (atau komplain ditolak admin) | Buyer / Admin | Otomatis berubah ke **`ready_to_payout`** |
| `cancelled` | Pembayaran kedaluwarsa atau pesanan dibatalkan / *full refund* | Sistem / Admin | `refunded` |

* Setelah status `payout_status` menjadi **`ready_to_payout`**, Admin BUMDes melakukan transfer manual ke rekening pemilik lapak dan mengunggah bukti transfer sehingga `payout_status` berubah menjadi **`paid_out`**.

---

## 8. Skema Database Final (15 Tabel MySQL)

### 1. `users`
* `id` `BIGINT UNSIGNED PK AUTO_INCREMENT`
* `name` `VARCHAR(120) NOT NULL`
* `email` `VARCHAR(120) UNIQUE NOT NULL`
* `phone` `VARCHAR(20) UNIQUE NOT NULL`
* `password` `VARCHAR(255) NOT NULL`
* `role` `ENUM('buyer', 'seller', 'warehouse_staff', 'admin_bumdes') DEFAULT 'buyer'`
* `avatar_url` `VARCHAR(255) NULL`
* `remember_token` `VARCHAR(100) NULL`
* `timestamps`

### 2. `user_addresses`
* `id` `BIGINT UNSIGNED PK AUTO_INCREMENT`
* `user_id` `BIGINT UNSIGNED FK -> users.id (CASCADE)`
* `recipient_name` `VARCHAR(120) NOT NULL`
* `phone` `VARCHAR(20) NOT NULL`
* `city_id` `INT NOT NULL`
* `city_name` `VARCHAR(100) NOT NULL`
* `full_address` `TEXT NOT NULL`
* `postal_code` `VARCHAR(10) NOT NULL`
* `is_default` `BOOLEAN DEFAULT FALSE`
* `timestamps`

### 3. `stores`
* `id` `BIGINT UNSIGNED PK AUTO_INCREMENT`
* `owner_user_id` `BIGINT UNSIGNED FK -> users.id (CASCADE)`
* `name` `VARCHAR(120) NOT NULL`
* `slug` `VARCHAR(140) UNIQUE NOT NULL`
* `craftsman_bio` `TEXT NULL`
* `hamlet_address` `VARCHAR(255) NOT NULL`
* `logo_url` `VARCHAR(255) NULL`
* `bank_name` `VARCHAR(50) NULL`
* `bank_account_number` `VARCHAR(50) NULL`
* `bank_account_holder` `VARCHAR(120) NULL`
* `status` `ENUM('pending', 'active', 'suspended') DEFAULT 'pending'`
* `timestamps`

### 4. `store_operators`
* `id` `BIGINT UNSIGNED PK AUTO_INCREMENT`
* `store_id` `BIGINT UNSIGNED FK -> stores.id (CASCADE)`
* `operator_user_id` `BIGINT UNSIGNED FK -> users.id (CASCADE)`
* `can_manage_products` `BOOLEAN DEFAULT TRUE`
* `can_manage_orders` `BOOLEAN DEFAULT TRUE`
* `can_chat` `BOOLEAN DEFAULT TRUE`
* `timestamps`

### 5. `categories`
* `id` `INT UNSIGNED PK AUTO_INCREMENT`
* `name` `VARCHAR(80) NOT NULL`
* `slug` `VARCHAR(100) UNIQUE NOT NULL`
* `timestamps`

### 6. `products`
* `id` `BIGINT UNSIGNED PK AUTO_INCREMENT`
* `store_id` `BIGINT UNSIGNED FK -> stores.id (CASCADE)`
* `category_id` `INT UNSIGNED FK -> categories.id (RESTRICT)`
* `name` `VARCHAR(160) NOT NULL`
* `slug` `VARCHAR(180) UNIQUE NOT NULL`
* `description` `TEXT NOT NULL`
* `price` `DECIMAL(12,2) NOT NULL`
* `stock` `INT DEFAULT 0`
* `availability_type` `ENUM('ready_stock', 'pre_order') DEFAULT 'ready_stock'`
* `preorder_days` `INT NULL`
* `finishing_type` `VARCHAR(60) NULL` *(contoh: Terakota Polos, Glasir, Bakar Hitam)*
* `weight_gram` `INT NOT NULL`
* `length_cm` `INT NOT NULL`
* `width_cm` `INT NOT NULL`
* `height_cm` `INT NOT NULL`
* `requires_wooden_crate` `BOOLEAN DEFAULT TRUE`
* `max_items_per_crate` `INT DEFAULT 1`
* `wooden_crate_fee` `DECIMAL(12,2) DEFAULT 0`
* `is_active` `BOOLEAN DEFAULT TRUE`
* `timestamps`

### 7. `product_images`
* `id` `BIGINT UNSIGNED PK AUTO_INCREMENT`
* `product_id` `BIGINT UNSIGNED FK -> products.id (CASCADE)`
* `image_url` `VARCHAR(255) NOT NULL`
* `is_primary` `BOOLEAN DEFAULT FALSE`
* `sort_order` `INT DEFAULT 0`
* `timestamps`

### 8. `product_wholesale_tiers`
* `id` `BIGINT UNSIGNED PK AUTO_INCREMENT`
* `product_id` `BIGINT UNSIGNED FK -> products.id (CASCADE)`
* `min_qty` `INT NOT NULL`
* `max_qty` `INT NULL`
* `unit_price` `DECIMAL(12,2) NOT NULL`
* `timestamps`

### 9. `cart_items`
* `id` `BIGINT UNSIGNED PK AUTO_INCREMENT`
* `user_id` `BIGINT UNSIGNED FK -> users.id (CASCADE)`
* `product_id` `BIGINT UNSIGNED FK -> products.id (CASCADE)`
* `quantity` `INT NOT NULL`
* `use_wooden_crate` `BOOLEAN DEFAULT TRUE`
* `buyer_note` `TEXT NULL`
* `timestamps`

### 10. `parent_orders`
* `id` `BIGINT UNSIGNED PK AUTO_INCREMENT`
* `invoice_number` `VARCHAR(50) UNIQUE NOT NULL`
* `buyer_id` `BIGINT UNSIGNED FK -> users.id (RESTRICT)`
* `shipping_address_snapshot` `JSON NOT NULL`
* `total_product_amount` `DECIMAL(12,2) NOT NULL`
* `total_shipping_amount` `DECIMAL(12,2) NOT NULL`
* `total_packing_amount` `DECIMAL(12,2) NOT NULL`
* `grand_total` `DECIMAL(12,2) NOT NULL`
* `payment_status` `ENUM('unpaid', 'paid', 'expired', 'failed') DEFAULT 'unpaid'`
* `timestamps`

### 11. `sub_orders`
* `id` `BIGINT UNSIGNED PK AUTO_INCREMENT`
* `parent_order_id` `BIGINT UNSIGNED FK -> parent_orders.id (CASCADE)`
* `store_id` `BIGINT UNSIGNED FK -> stores.id (RESTRICT)`
* `sub_order_number` `VARCHAR(50) UNIQUE NOT NULL`
* `subtotal_product` `DECIMAL(12,2) NOT NULL`
* `shipping_courier` `VARCHAR(50) NOT NULL`
* `shipping_service` `VARCHAR(50) NOT NULL`
* `shipping_cost` `DECIMAL(12,2) NOT NULL`
* `wooden_crate_cost` `DECIMAL(12,2) DEFAULT 0`
* `platform_fee_percent` `DECIMAL(5,2) NOT NULL`
* `platform_fee_amount` `DECIMAL(12,2) NOT NULL`
* `net_seller_amount` `DECIMAL(12,2) NOT NULL`
* `status` `ENUM('unpaid', 'paid_waiting_seller', 'in_production', 'at_warehouse_packing', 'shipped', 'disputed', 'completed', 'cancelled') DEFAULT 'unpaid'`
* `tracking_number` `VARCHAR(100) NULL`
* `warehouse_qc_photo_url` `VARCHAR(255) NULL`
* `warehouse_staff_id` `BIGINT UNSIGNED FK -> users.id (SET NULL) NULL`
* `shipped_at` `DATETIME NULL`
* `completed_at` `DATETIME NULL`
* `payout_status` `ENUM('held', 'ready_to_payout', 'paid_out', 'refunded') DEFAULT 'held'`
* `payout_proof_url` `VARCHAR(255) NULL`
* `paid_out_at` `DATETIME NULL`
* `paid_out_by` `BIGINT UNSIGNED FK -> users.id (SET NULL) NULL`
* `timestamps`

### 12. `order_items`
* `id` `BIGINT UNSIGNED PK AUTO_INCREMENT`
* `sub_order_id` `BIGINT UNSIGNED FK -> sub_orders.id (CASCADE)`
* `product_id` `BIGINT UNSIGNED FK -> products.id (RESTRICT)`
* `product_name_snapshot` `VARCHAR(160) NOT NULL`
* `unit_price_snapshot` `DECIMAL(12,2) NOT NULL`
* `quantity` `INT NOT NULL`
* `use_wooden_crate` `BOOLEAN NOT NULL`
* `crate_count_snapshot` `INT DEFAULT 0`
* `wooden_crate_fee_snapshot` `DECIMAL(12,2) DEFAULT 0`
* `subtotal` `DECIMAL(12,2) NOT NULL`
* `timestamps`

### 13. `payments`
* `id` `BIGINT UNSIGNED PK AUTO_INCREMENT`
* `parent_order_id` `BIGINT UNSIGNED FK -> parent_orders.id (CASCADE)`
* `merchant_order_id` `VARCHAR(50) UNIQUE NOT NULL`
* `duitku_reference` `VARCHAR(100) NULL`
* `payment_method` `VARCHAR(20) DEFAULT 'SP'`
* `amount` `DECIMAL(12,2) NOT NULL`
* `qr_string` `TEXT NULL`
* `result_code` `VARCHAR(10) NULL`
* `callback_signature` `VARCHAR(255) NULL`
* `raw_callback_payload` `JSON NULL`
* `expires_at` `DATETIME NOT NULL`
* `paid_at` `DATETIME NULL`
* `timestamps`

### 14. `disputes`
* `id` `BIGINT UNSIGNED PK AUTO_INCREMENT`
* `sub_order_id` `BIGINT UNSIGNED UNIQUE FK -> sub_orders.id (CASCADE)`
* `buyer_id` `BIGINT UNSIGNED FK -> users.id (RESTRICT)`
* `reason` `TEXT NOT NULL`
* `unboxing_video_url` `VARCHAR(255) NOT NULL`
* `resolution_type` `ENUM('full_refund', 'partial_refund', 'replacement', 'rejected') NULL`
* `refund_amount` `DECIMAL(12,2) DEFAULT 0`
* `status` `ENUM('open', 'under_review', 'resolved') DEFAULT 'open'`
* `resolved_by` `BIGINT UNSIGNED FK -> users.id (SET NULL) NULL`
* `admin_notes` `TEXT NULL`
* `timestamps`

### 15. `reviews`
* `id` `BIGINT UNSIGNED PK AUTO_INCREMENT`
* `order_item_id` `BIGINT UNSIGNED UNIQUE FK -> order_items.id (CASCADE)`
* `buyer_id` `BIGINT UNSIGNED FK -> users.id (RESTRICT)`
* `store_id` `BIGINT UNSIGNED FK -> stores.id (CASCADE)`
* `product_id` `BIGINT UNSIGNED FK -> products.id (CASCADE)`
* `rating` `TINYINT NOT NULL`
* `comment` `TEXT NULL`
* `photo_url` `VARCHAR(255) NULL`
* `timestamps`

---

## 9. Struktur Direktori Laravel

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Buyer/
│   │   │   ├── HomeController.php          # Katalog, filter kategori, profil lapak
│   │   │   ├── ProductDetailController.php # Detail produk, tabel grosir, ulasan
│   │   │   ├── CartController.php          # Keranjang terkelompok per lapak
│   │   │   ├── CheckoutController.php      # Kalkulasi ongkir & buat parent/sub order
│   │   │   ├── PaymentController.php       # Tampilkan Direct QRIS & polling status
│   │   │   └── OrderController.php         # Riwayat pesanan, konfirmasi terima, ulasan & komplain
│   │   ├── Seller/
│   │   │   ├── DashboardController.php     # Statistik lapak & laporan dana cair
│   │   │   ├── ProductController.php       # CRUD produk, dimensi, kapasitas peti & grosir
│   │   │   ├── OrderController.php         # Terima order, status PO & setor ke gudang
│   │   │   └── StoreSettingController.php  # Bio lapak & rekening bank (terkunci bagi operator)
│   │   ├── Admin/
│   │   │   ├── WarehouseQcController.php   # Upload foto QC gudang & input nomor resi
│   │   │   ├── PayoutController.php        # Pencairan dana manual & upload bukti transfer
│   │   │   ├── DisputeController.php       # Moderasi komplain (foto QC vs video unboxing)
│   │   │   └── StoreManagementController.php # Verifikasi lapak & penugasan operator pendamping
│   │   └── Webhook/
│   │       └── DuitkuCallbackController.php # Endpoint POST callback Duitku
│   └── Middleware/
│       ├── EnsureUserRole.php
│       └── EnsureStoreAccess.php           # Validasi owner_user_id ATAU store_operators
├── Models/                                 # 15 Model Eloquent lengkap dengan relasi
└── Services/
    ├── ShippingCalcService.php
    ├── CheckoutSplitService.php
    └── DuitkuService.php
```

---

## 10. Data Seeder Presentasi (`DatabaseSeeder`)

Untuk kebutuhan demo dan pengujian langsung, `DatabaseSeeder` wajib menghasilkan data awal berikut:
* **Akun Uji Tiap Role (password: `password`):**
  * `admin@kriyadesa.test` (`admin_bumdes`)
  * `gudang@kriyadesa.test` (`warehouse_staff` — sekaligus terdaftar sebagai operator pendamping untuk *Lapak Pak Budi*)
  * `budi@kriyadesa.test` (`seller` — pemilik *Lapak Pak Budi*)
  * `melati@kriyadesa.test` (`seller` — pemilik *Sanggar Melati*)
  * `pembeli@kriyadesa.test` (`buyer` — lengkap dengan 1 alamat pengiriman)
* **Kategori Awal:** *Pot & Media Tanam*, *Peralatan Dapur*, *Guci & Dekorasi*, *Suvenir & Grosir*.
* **Produk Awal:** Minimal 8 produk gerabah lintas lapak yang mencakup kombinasi `ready_stock`, `pre_order`, `max_items_per_crate = 1` (guci besar), `max_items_per_crate = 20` (suvenir mini), serta tingkatan harga grosir.