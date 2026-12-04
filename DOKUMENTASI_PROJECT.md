# Dokumentasi Struktur Project — KriyaDesa

Dokumentasi ini disusun sebagai panduan lengkap untuk memahami arsitektur, struktur folder, alur kode, skema database, routing, hingga sub-project pendukung yang ada di dalam repository **KriyaDesa (Marketplace Gerabah BUMDes)**.

---

## 1. Gambaran Umum Project

**KriyaDesa** adalah aplikasi web *e-commerce* multi-lapak tingkat desa (*Single-Village Multi-Vendor*) yang dikelola oleh **BUMDes** sebagai pusat operasional, gudang *Quality Control* (QC), pengemasan peti kayu, titik asal pengiriman tunggal, dan penampungan pembayaran sementara (*escrow* manual).

### Tech Stack Utama
| Lapisan | Teknologi |
| :--- | :--- |
| **Backend Framework** | Laravel 11.x (PHP `^8.2`) |
| **Autentikasi** | Laravel Breeze (session-based auth) + Custom RBAC Middleware |
| **Frontend** | Laravel Blade + Tailwind CSS + Alpine.js (`resources/js/app.js`) |
| **QRIS Renderer** | Library `qrcode` (`window.QRCode`) untuk merender QR string langsung di browser |
| **Payment Gateway** | Duitku API v2 Inquiry (Direct QRIS + Webhook Callback) |
| **Database** | MySQL / MariaDB / SQLite (sesuai konfigurasi `.env`) |
| **Storage Aset** | Disk `public` (`storage/app/public` -> `public/storage`) |
| **Testing** | PHPUnit 11 (`tests/Feature/KriyaDesaFlowTest.php`) |
| **Sub-Project Video** | Remotion + React 19 (`video-bumper/`) untuk membuat video bumper promosi |

---

## 2. Peta Struktur Direktori Root

```text
Project Akhir/
├── app/                              # Inti logika aplikasi Laravel (Controllers, Models, Services, Middleware)
├── bootstrap/
│   └── app.php                       # Registrasi routing, alias middleware ('role', 'store.access'), pengecualian CSRF webhook
├── config/
│   └── services.php                  # Konfigurasi Duitku & persentase komisi platform (PLATFORM_FEE_PERCENT)
├── database/
│   ├── migrations/                   # Definisi skema 15 tabel database + tabel bawaan Laravel
│   └── seeders/DatabaseSeeder.php    # Generator akun uji tiap role, lapak, kategori, 10 produk & gambar SVG
├── public/                           # Document root web server (index.php, build/, storage symlink)
├── resources/
│   ├── css/app.css                   # Entrypoint Tailwind CSS
│   ├── js/app.js                     # Inisialisasi Alpine.js & QRCode
│   └── views/                        # Seluruh tampilan Blade (Buyer, Seller, Admin/Gudang, Auth, Layouts)
├── routes/
│   ├── web.php                       # Rute utama aplikasi (Buyer, Seller, Warehouse, Admin, Webhook)
│   ├── auth.php                      # Rute autentikasi Breeze (login, register, reset password, dll.)
│   └── console.php                   # Rute command Artisan
├── storage/                          # File unggahan (foto produk, QC gudang, video unboxing, bukti transfer) & log
├── tests/
│   └── Feature/KriyaDesaFlowTest.php # Pengujian end-to-end seluruh alur bisnis KriyaDesa
├── video-bumper/                     # Sub-project terpisah berbasis Remotion untuk render video promo MP4
├── master_spesifikasi_aplikasi_kriyadesa_spec.md  # Dokumen spesifikasi bisnis awal (SPEC)
├── composer.json                     # Dependensi PHP & script `composer dev`
├── package.json                      # Dependensi frontend Laravel (Vite, Tailwind, Alpine.js, qrcode)
└── vite.config.js                    # Konfigurasi bundler aset frontend
```

---

## 3. Arsitektur Backend (`app/`)

Secara struktur, aplikasi memisahkan tanggung jawab menjadi **4 lapisan utama**: **Middleware**, **Controllers**, **Services**, dan **Models**.

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Auth/                     # Controller autentikasi bawaan Laravel Breeze
│   │   ├── Buyer/                    # Katalog, detail produk, keranjang, checkout, QRIS, pesanan pembeli
│   │   ├── Seller/                   # Dashboard lapak, CRUD produk, pesanan masuk, pengaturan lapak
│   │   ├── Admin/                    # Gudang QC, pencairan dana, moderasi komplain, verifikasi lapak & operator
│   │   ├── Webhook/                  # Endpoint penerima callback pelunasan dari Duitku
│   │   └── ProfileController.php     # Edit profil & hapus akun pengguna
│   ├── Middleware/
│   │   ├── EnsureUserRole.php        # Alias 'role': membatasi akses berdasarkan users.role
│   │   └── EnsureStoreAccess.php     # Alias 'store.access': akses pemilik lapak ATAU operator pendamping
│   └── Requests/                     # Form Request validasi auth & profil
├── Models/                           # 15 Model Eloquent + relasi & helper atribut
├── Providers/AppServiceProvider.php  # Service provider aplikasi
├── Services/
│   ├── ShippingCalcService.php       # Perhitungan peti kayu, berat volumetrik, dan tarif kurir
│   ├── CheckoutSplitService.php      # Pemecahan 1 checkout menjadi N sub-order per lapak + komisi
│   └── DuitkuService.php             # Inquiry Direct QRIS, verifikasi callback, pelunasan & potong stok atomik
└── View/Components/                  # AppLayout & GuestLayout (komponen kelas Breeze)
```

### 3.1. Middleware & Hak Akses (RBAC)

1. **`EnsureUserRole` (`role:role1,role2`)** — `app/Http/Middleware/EnsureUserRole.php`
   - Memeriksa apakah `auth()->user()->role` termasuk dalam daftar role yang diizinkan. Jika tidak, mengembalikan HTTP `403`.
   - 4 role pada kolom `users.role`:
     - `buyer`: Pembeli umum.
     - `seller`: Pengrajin / pemilik lapak.
     - `warehouse_staff`: Staf gudang BUMDes (QC fisik, packing kayu, input resi).
     - `admin_bumdes`: Super Admin & Bendahara BUMDes.

2. **`EnsureStoreAccess` (`store.access` / `store.access:products` / `store.access:orders`)** — `app/Http/Middleware/EnsureStoreAccess.php`
   - Mengatur fitur **Co-Managed Storefront (Operator Pendamping)**:
     - Jika user adalah `seller`, middleware mengambil lapak berdasarkan `stores.owner_user_id`.
     - Jika user adalah `admin_bumdes` atau `warehouse_staff`, middleware memeriksa tabel `store_operators`. Jika terdaftar, user bisa masuk ke Seller Center dalam **Mode Operator BUMDes**, bahkan bisa berpindah lapak (`?switch_store=ID`) melalui session `active_seller_store_id`.
     - Parameter izin opsional `:products` dan `:orders` memeriksa kolom `can_manage_products` dan `can_manage_orders` pada `store_operators`.
     - Middleware menyuntikkan variabel `activeStore`, `isStoreOperator`, `storeOperatorRecord`, dan `accessibleStores` ke `Request` dan seluruh Blade View (`View::share`).
     - Jika `seller` belum memiliki lapak, otomatis diarahkan ke `seller.settings.edit` untuk mengajukan lapak baru.

---

### 3.2. Service Layer (`app/Services/`)

Memisahkan logika bisnis kompleks dari controller agar mudah diuji dan dirawat:

#### A. `ShippingCalcService.php`
Menangani seluruh perhitungan logistik gerabah dari titik asal tunggal (Gudang BUMDes):
- **Daftar Kota & Zona Tarif (`getCities`)**: Menyediakan 11 kota tujuan dengan `zone_multiplier` (contoh: Sidoarjo `0.9`, Surabaya/Malang `1.0`, Yogyakarta/Semarang `1.2`, Jakarta/Bandung `1.5`, Denpasar `1.7`, Makassar `2.5`, Medan `2.6`).
- **Kalkulasi Per Item (`calculateItemMetrics`)**:
  - Menentukan `unit_price` melalui `$product->resolveUnitPrice($quantity)` (otomatis memilih harga grosir bertingkat jika kuantitas memenuhi `product_wholesale_tiers`).
  - Menghitung kebutuhan peti kayu: `ceil($quantity / max(1, $product->max_items_per_crate))` jika produk wajib peti kayu atau pembeli memilih peti kayu.
  - Menambahkan berat kayu sebesar **`1.500 gram` (1,5 kg) per peti**.
  - Menghitung berat volumetrik: `((length_cm * width_cm * height_cm * quantity) / 6000) * 1000`.
  - Berat tertagih item = `max(berat_aktual, berat_volumetrik) + berat_peti_kayu`.
- **Kalkulasi Berat Sub-Order (`calculateSubOrderBilledWeightKg`)**: Menjumlahkan `chargeable_weight_gram` semua item di satu lapak lalu membulatkan ke atas per `1.000 gram` (`ceil(... / 1000)`), minimal `1 kg`.
- **Opsi Kurir (`getShippingOptions`)**: Menyediakan 4 layanan (`JNE|REG`, `JNE|JTR` min 5 kg, `J&T|CARGO` min 3 kg, `POS|KILAT`), dibulatkan ke kelipatan Rp 500 terdekat.

#### B. `CheckoutSplitService.php`
Menangani preview checkout dan pembuatan order multi-lapak:
- **`buildPreview()`**: Mengelompokkan `cart_items` berdasarkan `store_id`, memvalidasi produk aktif & ketersediaan stok (`ready_stock`), menghitung ongkir & peti per lapak, serta menghitung komisi BUMDes (`PLATFORM_FEE_PERCENT`, default `5%`) **hanya dari `subtotal_product`** (`net_seller_amount = subtotal_product - platform_fee_amount`).
- **`checkout()`**: Berjalan dalam `DB::transaction()`:
  1. Membuat **1 `ParentOrder`** (kode unik `INV-KD-YYYYMMDD-XXXXXX`, menyimpan `shipping_address_snapshot` JSON dan total keseluruhan).
  2. Membuat **`N` `SubOrder`** (satu per lapak, kode `INV-...-S1`, `-S2`, dst.) berstatus awal `unpaid` dan `payout_status = held`.
  3. Membuat **`OrderItem`** beserta *snapshot* nama produk, harga satuan efektif, jumlah peti, dan biaya peti.
  4. Menghapus `cart_items` milik pembeli.
  5. Memanggil `DuitkuService::createQrisInquiry()` untuk menghasilkan QRIS.

#### C. `DuitkuService.php`
Menangani siklus hidup pembayaran Direct QRIS:
- **`createQrisInquiry()`**: Mengirim request ke Duitku v2 Inquiry (`sandbox` / `production`) menggunakan signature `md5($merchantCode . $merchantOrderId . $paymentAmount . $apiKey)`. Jika kredensial `.env` masih placeholder (`DS00000` / `sandbox_api_key`) atau jaringan gagal, sistem otomatis membuat **fallback QRIS payload lokal** (`DK-SIM-...`) agar demo tetap berjalan lancar, lalu menyimpannya ke tabel `payments`.
- **`verifyCallbackSignature()`**: Memvalidasi kesesuaian `merchantCode` dan `md5($merchantCode . $amount . $merchantOrderId . $apiKey)` dengan `hash_equals()`.
- **`settlePaidOrder()`**: Berjalan secara atomik (`DB::transaction` + `lockForUpdate()`):
  - Mengubah `payments.result_code = '00'` & `paid_at = now()`.
  - Mengubah `parent_orders.payment_status = 'paid'`.
  - Mengubah `sub_orders.status` dari `unpaid` menjadi `paid_waiting_seller`.
  - **Memotong stok (`products.stock`)** hanya untuk produk bertipe `ready_stock` (stok tidak dipotong saat checkout agar stok tidak terkunci oleh order yang belum dibayar).

---

### 3.3. Daftar Controllers (`app/Http/Controllers/`)

| Namespace | Controller | Tanggung Jawab Utama |
| :--- | :--- | :--- |
| **Buyer** | `HomeController` | Katalog produk lintas lapak, pencarian, filter (kategori, ketersediaan, finishing, lapak), statistik desa, dan profil publik lapak (`/lapak/{slug}`). |
| **Buyer** | `ProductDetailController` | Halaman detail produk (`/produk/{slug}`), tabel harga grosir, ulasan pembeli, dan produk terkait. |
| **Buyer** | `CartController` | Menampilkan keranjang dikelompokkan per lapak, tambah item, ubah jumlah/opsi peti kayu/catatan, dan hapus item. |
| **Buyer** | `CheckoutController` | Halaman checkout, tambah alamat pengiriman, endpoint JSON `/checkout/preview` untuk hitung ulang ongkir dinamis, dan proses checkout. |
| **Buyer** | `PaymentController` | Menampilkan halaman Direct QRIS (`/orders/{invoice}/pay`), endpoint polling JSON `/status`, dan tombol simulasi pelunasan lokal (`local`/`testing`). |
| **Buyer** | `OrderController` | Daftar pesanan pembeli (`ParentOrder` + `SubOrder`), detail sub-order, konfirmasi barang diterima (`shipped` -> `completed`), pengajuan komplain pecah + upload video unboxing (`disputed`), dan kirim ulasan bergambar. |
| **Seller** | `DashboardController` | Ringkasan jumlah produk, pesanan menunggu/produksi, rekap dana (`held`, `ready_to_payout`, `paid_out`), serta riwayat pencairan. |
| **Seller** | `ProductController` | CRUD produk gerabah (dimensi PxLxT, berat, tipe `ready_stock`/`pre_order`, konfigurasi peti kayu, upload multi-gambar, dan harga grosir bertingkat). |
| **Seller** | `OrderController` | Daftar pesanan masuk lapak, terima pesanan (`paid_waiting_seller` -> `in_production`), dan setor barang ke Gudang BUMDes (`in_production` -> `at_warehouse_packing`). |
| **Seller** | `StoreSettingController` | Pengaturan profil lapak, logo, bio, dan rekening bank. **Jika diakses operator (`$isStoreOperator === true`), field rekening bank diabaikan di server & `readonly` di form.** |
| **Admin** | `WarehouseQcController` | Antrean barang masuk gudang (`at_warehouse_packing`), upload foto bukti QC sebelum dipeti kayu, serta input nomor resi ekspedisi (`shipped`). |
| **Admin** | `PayoutController` | Rekap keuangan escrow & komisi BUMDes, filter status pencairan, dan eksekusi pencairan manual (`ready_to_payout` -> `paid_out`) dengan wajib upload bukti transfer/kwitansi. |
| **Admin** | `DisputeController` | Daftar & detail moderasi komplain (membandingkan foto QC gudang vs video unboxing pembeli secara berdampingan) dan eksekusi resolusi (`full_refund`, `partial_refund`, `replacement`, `rejected`). |
| **Admin** | `StoreManagementController` | Verifikasi/ubah status lapak (`pending`, `active`, `suspended`) serta penugasan & penghapusan operator pendamping (`store_operators`). |
| **Webhook** | `DuitkuCallbackController` | Menerima HTTP `POST /api/duitku/callback` dari Duitku, memverifikasi signature, dan memicu `settlePaidOrder()` atau menandai `failed`/`cancelled`. |

---

## 4. Skema Database & Relasi Model (`database/migrations/` & `app/Models/`)

Terdapat **15 tabel domain utama** (ditambah tabel `password_reset_tokens`, `sessions`, `cache`, `jobs` bawaan Laravel).

### Kelompok Tabel & Model
1. **Pengguna & Alamat**
   - `users` (`User`): Menyimpan akun dengan `role` (`buyer`, `seller`, `warehouse_staff`, `admin_bumdes`) serta `phone` unik.
   - `user_addresses` (`UserAddress`): Daftar alamat pembeli lengkap dengan `city_id` untuk kalkulasi zona ongkir.
2. **Lapak & Operator**
   - `stores` (`Store`): Profil lapak pengrajin, rekening bank pencairan, dan `status` (`pending`, `active`, `suspended`).
   - `store_operators` (`StoreOperator`): Tabel pivot penugasan staf BUMDes/gudang sebagai operator pendamping lapak dengan hak izin granular (`can_manage_products`, `can_manage_orders`, `can_chat`).
3. **Katalog & Keranjang**
   - `categories` (`Category`): Kategori produk gerabah.
   - `products` (`Product`): Data produk, stok, tipe (`ready_stock`/`pre_order`), `finishing_type`, dimensi fisik (`weight_gram`, `length_cm`, `width_cm`, `height_cm`), dan aturan peti kayu (`requires_wooden_crate`, `max_items_per_crate`, `wooden_crate_fee`).
   - `product_images` (`ProductImage`): Multi-foto produk beserta penanda `is_primary` dan `sort_order`.
   - `product_wholesale_tiers` (`ProductWholesaleTier`): Harga grosir bertingkat (`min_qty`, `max_qty`, `unit_price`).
   - `cart_items` (`CartItem`): Item keranjang per pembeli, pilihan `use_wooden_crate`, dan `buyer_note`.
4. **Transaksi & Pembayaran**
   - `parent_orders` (`ParentOrder`): Tagihan induk gabungan lintas lapak (`invoice_number`, `shipping_address_snapshot`, `grand_total`, `payment_status`).
   - `sub_orders` (`SubOrder`): Pesanan pecahan per lapak (`sub_order_number`, kurir, biaya ongkir & peti, perhitungan `platform_fee_amount` & `net_seller_amount`, `status`, data QC & resi gudang, serta status `payout_status` & `payout_proof_url`).
   - `order_items` (`OrderItem`): Detail barang yang dibeli dengan *snapshot* harga dan biaya peti pada saat checkout.
   - `payments` (`Payment`): Data transaksi Duitku QRIS (`duitku_reference`, `qr_string`, `result_code`, `raw_callback_payload`, `expires_at`, `paid_at`).
5. **Komplain & Ulasan**
   - `disputes` (`Dispute`): Komplain barang pecah (1-to-1 dengan `sub_orders`), `unboxing_video_url`, `resolution_type`, `refund_amount`, `status`, dan catatan admin.
   - `reviews` (`Review`): Ulasan & rating bintang 1–5 (1-to-1 dengan `order_items`) beserta foto opsional.

### Diagram Relasi Utama
```text
User (buyer) ──< UserAddress
             ──< CartItem >── Product
             ──< ParentOrder ──1 Payment
                             ──< SubOrder >── Store ──< StoreOperator >── User (staff/admin)
                                    │            │
                                    │            └──< Product ──< ProductImage
                                    │                         ──< ProductWholesaleTier
                                    ├──1 Dispute
                                    └──< OrderItem ──1 Review
```

---

## 5. Peta Routing (`routes/web.php` & `bootstrap/app.php`)

### A. Publik (Tanpa Login)
| Method & URL | Name | Tujuan |
| :--- | :--- | :--- |
| `GET /` | `home` | Halaman utama & katalog gerabah |
| `GET /lapak/{slug}` | `store.show` | Profil publik sanggar / lapak pengrajin |
| `GET /produk/{slug}` | `product.show` | Detail produk, grosir, dan ulasan |

### B. Webhook Eksternal (Bebas CSRF di `bootstrap/app.php`)
| Method & URL | Name | Tujuan |
| :--- | :--- | :--- |
| `POST /api/duitku/callback` | `duitku.callback` | Callback status pembayaran dari server Duitku |

### C. Redirect Dashboard Berbasis Role
- `GET /dashboard` (`auth`) otomatis mengarahkan pengguna sesuai rolenya:
  - `admin_bumdes` -> `admin.payouts.index` (`/admin/payouts`)
  - `warehouse_staff` -> `warehouse.qc.index` (`/warehouse/qc`)
  - `seller` -> `seller.dashboard` (`/seller`)
  - `buyer` -> `buyer.orders.index` (`/orders`)

### D. Area Buyer (`middleware: auth`)
- **Profil**: `/profile` (`profile.edit`, `profile.update`, `profile.destroy`)
- **Keranjang**: `/cart` (`cart.index`, `cart.store`, `cart.update`, `cart.destroy`)
- **Checkout**: `/checkout`, `/checkout/addresses`, `/checkout/preview` (JSON), `POST /checkout`
- **Pembayaran QRIS**: `/orders/{invoice_number}/pay`, `/orders/{invoice_number}/status` (JSON polling), `POST /orders/{invoice_number}/simulate-callback` (hanya `local`/`testing`)
- **Pesanan, Komplain & Ulasan**: `/orders`, `/orders/sub/{subOrder}`, `POST .../confirm`, `POST .../dispute`, `POST /orders/items/{orderItem}/review`

### E. Area Seller Center (`/seller`, `middleware: auth, store.access`)
- `GET /seller` (`seller.dashboard`)
- `GET/POST /seller/settings` (`seller.settings.edit`, `seller.settings.update`)
- **Produk (`store.access:products`)**: Resource CRUD `/seller/products`
- **Pesanan (`store.access:orders`)**: `/seller/orders`, `POST .../accept`, `POST .../deliver-warehouse`

### F. Area Gudang BUMDes (`/warehouse`, `middleware: auth, role:warehouse_staff,admin_bumdes`)
- `GET /warehouse/qc` (`warehouse.qc.index`)
- `POST /warehouse/qc/{subOrder}/photo` (`warehouse.qc.photo`)
- `POST /warehouse/qc/{subOrder}/ship` (`warehouse.qc.ship`)

### G. Area Admin BUMDes (`/admin`, `middleware: auth, role:admin_bumdes`)
- **Lapak & Operator**: `GET /admin/stores`, `PATCH .../status`, `POST .../operators`, `DELETE .../operators/{storeOperator}`
- **Pencairan Dana**: `GET /admin/payouts`, `POST /admin/payouts/{subOrder}/process`
- **Moderasi Komplain**: `GET /admin/disputes`, `GET /admin/disputes/{dispute}`, `POST .../resolve`

*(Rute autentikasi Breeze seperti `/login`, `/register`, `/logout`, `/forgot-password` didefinisikan di `routes/auth.php`.)*

---

## 6. Alur Bisnis & State Machine Status Pesanan (`sub_orders`)

Setiap pembelian multi-lapak menghasilkan 1 `ParentOrder` dan 1 `SubOrder` per lapak. Siklus hidup `sub_orders.status` dan `sub_orders.payout_status` berjalan sebagai berikut:

```text
[Checkout]
   │  status: unpaid | payout_status: held
   ▼
[Webhook Duitku '00' / Simulasi Lunas]  ──► Potong stok produk ready_stock
   │  status: paid_waiting_seller | payout_status: held
   ▼
[Seller Terima Pesanan]
   │  status: in_production | payout_status: held
   ▼
[Seller Setor ke Gudang BUMDes]
   │  status: at_warehouse_packing | payout_status: held
   ▼
[Staf Gudang Upload Foto QC & Input Resi]
   │  status: shipped | payout_status: held
   ├─────────────────────────────────────────────┐
   ▼ (Buyer klik "Pesanan Diterima")              ▼ (Buyer komplain + video unboxing)
status: completed                            status: disputed (payout tetap held)
payout_status: ready_to_payout                   │
   │                                             ▼ (Admin BUMDes moderasi)
   │                                    ┌────────┴─────────┬──────────────┐
   │                                 rejected        full_refund     replacement /
   │                              (completed /      (cancelled /    partial_refund
   │                             ready_to_payout)    refunded)
   ▼
[Admin BUMDes Transfer Manual + Upload Bukti]
   status: completed | payout_status: paid_out
```

### Aturan Pembagian Keuangan (Escrow Manual)
- **Komisi BUMDes (`platform_fee_percent`, default 5%)** hanya memotong `subtotal_product`.
- **Dana Bersih Pengrajin (`net_seller_amount`)** = `subtotal_product - platform_fee_amount`.
- **Dana Operasional di Kas BUMDes** = `platform_fee_amount + shipping_cost + wooden_crate_cost` (ongkos kirim dan biaya peti kayu tidak masuk ke pencairan pengrajin karena dibayarkan langsung oleh gudang BUMDes ke ekspedisi dan pengrajin peti).

---

## 7. Struktur Frontend & Tampilan (`resources/`)

### 7.1. Layout & Komponen Blade (`resources/views/`)
- **`layouts/kriyadesa.blade.php`** & **`components/kriyadesa-layout.blade.php`**: Kerangka utama marketplace dengan palet warna **Terakota & Krem Kapur** (`#FAF7F2` background, `#B85032` primary, `#26211D` teks utama, `#E8DFD5` border, `#2E6F40` hijau ready, `#B45309` amber PO/peti kayu).
- **`components/seller-layout.blade.php`**: Sidebar Seller Center + banner kuning *"Mode Operator BUMDes"* lengkap dengan dropdown pemindah lapak (`switch_store`) jika operator mengelola lebih dari 1 lapak.
- **`components/admin-layout.blade.php`**: Sidebar panel operasional Gudang QC & Admin BUMDes.
- **Halaman Blade per Domain**:
  - `buyer/`: `home`, `store-profile`, `product-detail`, `cart`, `checkout`, `payment-qris`, `orders`, `order-detail`.
  - `seller/`: `dashboard`, `settings`, `products/index`, `products/form`, `orders/index`.
  - `admin/`: `warehouse-qc`, `payouts`, `stores`, `disputes/index`, `disputes/show`.
  - `auth/` & `profile/`: Halaman login, registrasi, reset password, dan pengaturan akun.

### 7.2. JavaScript (`resources/js/app.js`)
- Memuat **Alpine.js** untuk interaktivitas ringan di sisi klien (seperti kalkulasi ulang preview ongkir di checkout dan *polling* status pembayaran QRIS setiap beberapa detik di halaman `payment-qris.blade.php`).
- Memuat **`qrcode`** (`window.QRCode`) untuk merender `payments.qr_string` menjadi gambar QR Code secara langsung di browser tanpa bergantung pada layanan eksternal.

---

## 8. Sub-Project Pendukung: `video-bumper/`

Di dalam folder `video-bumper/` terdapat project **Node.js terpisah** berbasis **Remotion** (`remotion ^4.0.547`, React 19) yang digunakan untuk membuat video promosi/bumper aplikasi KriyaDesa berdurasi 60 detik (`1800 frames @ 30fps`).

```text
video-bumper/
├── package.json              # Script preview (`remotion studio`) & render MP4/GIF
├── remotion.config.js        # Konfigurasi Remotion
├── public/                   # Aset logo (`logo.jpeg`, `logo-mark.jpeg`)
├── out/                      # Hasil render video (`kriyadesa-bumper*.mp4`)
└── src/
    ├── index.jsx & Root.jsx  # Entrypoint komposisi Remotion
    ├── theme.jsx             # Konstanta warna & font (senada dengan tema Terakota KriyaDesa)
    ├── BumperVideo.jsx       # Timeline utama 6 scene + transisi
    └── scenes/               # Intro, Scene1Catalog, Scene2Cart, Scene3QRIS, Scene4QC, Outro
```

---

## 9. Pengujian (`tests/`) & Data Seeder (`DatabaseSeeder`)

### 9.1. Data Uji Bawaan (`database/seeders/DatabaseSeeder.php`)
Menjalankan `php artisan db:seed` akan membuat:
- **5 Akun Uji** (semua password: `password`):
  - `admin@kriyadesa.test` (`admin_bumdes`)
  - `gudang@kriyadesa.test` (`warehouse_staff` — juga ditugaskan sebagai operator pendamping *Lapak Pak Budi*)
  - `budi@kriyadesa.test` (`seller` — pemilik *Lapak Pak Budi*)
  - `melati@kriyadesa.test` (`seller` — pemilik *Sanggar Melati*)
  - `pembeli@kriyadesa.test` (`buyer` — lengkap dengan alamat default di Surabaya)
- **4 Kategori**: *Pot & Media Tanam*, *Peralatan Dapur*, *Guci & Dekorasi*, *Suvenir & Grosir*.
- **10 Produk Gerabah** lintas lapak (kombinasi `ready_stock`, `pre_order`, harga grosir bertingkat, dan variasi kapasitas peti kayu) beserta gambar SVG yang otomatis dibuat di `storage/app/public/seed/products/`.

### 9.2. Automated Feature Test (`tests/Feature/KriyaDesaFlowTest.php`)
Menguji seluruh skenario kritis secara otomatis:
1. Rendering halaman katalog publik, profil lapak, dan detail produk.
2. Akurasi `ShippingCalcService` (jumlah peti, berat volumetrik vs aktual, tambahan 1.500g per peti, harga grosir).
3. Alur penuh *multi-vendor checkout* -> *unpaid* (stok belum terpotong) -> webhook Duitku `00` (stok terpotong) -> proses seller -> QC & resi gudang -> konfirmasi terima pembeli -> payout admin -> ulasan pembeli.
4. Keamanan **Mode Operator BUMDes** (operator dapat memperbarui bio lapak, tetapi manipulasi rekening bank diabaikan oleh server).
5. Alur komplain barang pecah dengan upload video unboxing hingga resolusi `full_refund` oleh Admin BUMDes.
6. Proteksi RBAC antar role.

---

## 10. Panduan Cepat Menjalankan Project

### Aplikasi Web Laravel
```bash
# 1. Instal dependensi PHP & JS
composer install
npm install

# 2. Salin konfigurasi environment & buat app key
cp .env.example .env
php artisan key:generate

# 3. Buat symlink storage publik (wajib untuk gambar produk, QC, video, & bukti transfer)
php artisan storage:link

# 4. Jalankan migrasi & seeder data demo
php artisan migrate --seed

# 5. Jalankan server lokal (Laravel + Vite + Queue + Pail) atau manual
composer dev
# atau terpisah:
php artisan serve
npm run dev

# 6. Menjalankan automated test
php artisan test
```

### Sub-Project Video Bumper (Opsional)
```bash
cd video-bumper
npm install
npm run preview   # Membuka Remotion Studio di browser
npm run render    # Merender video ke out/kriyadesa-bumper.mp4
```
