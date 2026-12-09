<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class SellerProductImageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seller_can_place_new_uploaded_photo_first_as_primary_image(): void
    {
        $budi = User::where('email', 'budi@kriyadesa.test')->firstOrFail();
        $product = Product::where('slug', 'guci-terakota-ukir-klasik-60cm')->firstOrFail();
        $oldPrimary = $product->images()->where('is_primary', true)->firstOrFail();

        $newPhoto = UploadedFile::fake()->image('guci-baru.jpg');

        $this->actingAs($budi)->get(route('seller.products.edit', $product))
            ->assertOk()
            ->assertSee('Galeri Foto Produk')
            ->assertDontSee('Jadikan foto baru pertama sebagai Foto Utama')
            ->assertDontSee('name="primary_image_id"', false);

        $this->actingAs($budi)->put(route('seller.products.update', $product), [
            'category_id' => $product->category_id,
            'name' => $product->name,
            'description' => $product->description,
            'price' => (int) $product->price,
            'availability_type' => $product->availability_type,
            'stock' => $product->stock,
            'weight_gram' => $product->weight_gram,
            'length_cm' => $product->length_cm,
            'width_cm' => $product->width_cm,
            'height_cm' => $product->height_cm,
            'max_items_per_crate' => $product->max_items_per_crate,
            'wooden_crate_fee' => (int) $product->wooden_crate_fee,
            'is_active' => '1',
            'gallery_order' => ['new:0', 'existing:' . $oldPrimary->id],
            'images' => [$newPhoto],
        ])->assertRedirect(route('seller.products.index'));

        $product->refresh()->load('images');
        $this->assertCount(2, $product->images);

        $newPrimary = $product->images->firstWhere('is_primary', true);
        $this->assertNotNull($newPrimary);
        $this->assertNotEquals($oldPrimary->id, $newPrimary->id);
        $this->assertEquals(1, $newPrimary->sort_order);
        $this->assertEquals($newPrimary->image_url, $product->primary_image_url);
        $this->assertFalse($oldPrimary->fresh()->is_primary);
        $this->assertEquals(2, $oldPrimary->fresh()->sort_order);
        Storage::disk('public')->assertExists(Str::after($newPrimary->image_url, 'storage/'));
    }

    public function test_seller_can_reorder_existing_photos_and_delete_first_photo(): void
    {
        $budi = User::where('email', 'budi@kriyadesa.test')->firstOrFail();
        $product = Product::where('slug', 'guci-terakota-ukir-klasik-60cm')->firstOrFail();

        $secondPath = UploadedFile::fake()->image('sudut-2.jpg')->store('products', 'public');
        $secondImage = ProductImage::create([
            'product_id' => $product->id,
            'image_url' => 'storage/' . $secondPath,
            'is_primary' => false,
            'sort_order' => 2,
        ]);

        $thirdPath = UploadedFile::fake()->image('sudut-3.jpg')->store('products', 'public');
        $thirdImage = ProductImage::create([
            'product_id' => $product->id,
            'image_url' => 'storage/' . $thirdPath,
            'is_primary' => false,
            'sort_order' => 3,
        ]);

        $oldPrimary = $product->images()->where('is_primary', true)->firstOrFail();

        // Reorder to: secondImage -> thirdImage -> oldPrimary
        $this->actingAs($budi)->put(route('seller.products.update', $product), [
            'category_id' => $product->category_id,
            'name' => $product->name,
            'description' => $product->description,
            'price' => (int) $product->price,
            'availability_type' => $product->availability_type,
            'stock' => $product->stock,
            'weight_gram' => $product->weight_gram,
            'length_cm' => $product->length_cm,
            'width_cm' => $product->width_cm,
            'height_cm' => $product->height_cm,
            'max_items_per_crate' => $product->max_items_per_crate,
            'wooden_crate_fee' => (int) $product->wooden_crate_fee,
            'is_active' => '1',
            'gallery_order' => [
                'existing:' . $secondImage->id,
                'existing:' . $thirdImage->id,
                'existing:' . $oldPrimary->id,
            ],
        ])->assertRedirect(route('seller.products.index'));

        $product->refresh()->load('images');
        $this->assertEquals($secondImage->image_url, $product->primary_image_url);
        $this->assertTrue($secondImage->fresh()->is_primary);
        $this->assertEquals(1, $secondImage->fresh()->sort_order);
        $this->assertFalse($thirdImage->fresh()->is_primary);
        $this->assertEquals(2, $thirdImage->fresh()->sort_order);
        $this->assertFalse($oldPrimary->fresh()->is_primary);
        $this->assertEquals(3, $oldPrimary->fresh()->sort_order);

        // Delete current first (secondImage) -> thirdImage becomes #1 primary
        $this->actingAs($budi)->put(route('seller.products.update', $product), [
            'category_id' => $product->category_id,
            'name' => $product->name,
            'description' => $product->description,
            'price' => (int) $product->price,
            'availability_type' => $product->availability_type,
            'stock' => $product->stock,
            'weight_gram' => $product->weight_gram,
            'length_cm' => $product->length_cm,
            'width_cm' => $product->width_cm,
            'height_cm' => $product->height_cm,
            'max_items_per_crate' => $product->max_items_per_crate,
            'wooden_crate_fee' => (int) $product->wooden_crate_fee,
            'is_active' => '1',
            'delete_image_ids' => [$secondImage->id],
            'gallery_order' => [
                'existing:' . $thirdImage->id,
                'existing:' . $oldPrimary->id,
            ],
        ])->assertRedirect(route('seller.products.index'));

        $this->assertDatabaseMissing('product_images', ['id' => $secondImage->id]);
        Storage::disk('public')->assertMissing($secondPath);

        $product->refresh()->load('images');
        $this->assertCount(2, $product->images);
        $this->assertTrue($thirdImage->fresh()->is_primary);
        $this->assertEquals(1, $thirdImage->fresh()->sort_order);
        $this->assertEquals($thirdImage->image_url, $product->primary_image_url);
        $this->assertFalse($oldPrimary->fresh()->is_primary);
        $this->assertEquals(2, $oldPrimary->fresh()->sort_order);
    }

    public function test_seller_can_reorder_photos_when_creating_new_product(): void
    {
        $budi = User::where('email', 'budi@kriyadesa.test')->firstOrFail();
        $template = Product::where('slug', 'guci-terakota-ukir-klasik-60cm')->firstOrFail();

        $firstPhoto = UploadedFile::fake()->image('foto-pertama.jpg');
        $secondPhoto = UploadedFile::fake()->image('foto-kedua.jpg');

        $this->actingAs($budi)->get(route('seller.products.create'))
            ->assertOk()
            ->assertSee('Galeri Foto Produk');

        $this->actingAs($budi)->post(route('seller.products.store'), [
            'category_id' => $template->category_id,
            'name' => 'Vas Gerabah Drag Test',
            'description' => 'Vas gerabah dengan urutan galeri kustom.',
            'price' => 150000,
            'availability_type' => 'ready_stock',
            'stock' => 10,
            'weight_gram' => 1500,
            'length_cm' => 20,
            'width_cm' => 20,
            'height_cm' => 30,
            'max_items_per_crate' => 2,
            'wooden_crate_fee' => 25000,
            'is_active' => '1',
            'gallery_order' => ['new:1', 'new:0'],
            'images' => [$firstPhoto, $secondPhoto],
        ])->assertRedirect(route('seller.products.index'));

        $created = Product::where('name', 'Vas Gerabah Drag Test')->firstOrFail();
        $images = $created->images()->get();

        $this->assertCount(2, $images);
        $this->assertTrue($images[0]->is_primary);
        $this->assertEquals(1, $images[0]->sort_order);
        $this->assertFalse($images[1]->is_primary);
        $this->assertEquals(2, $images[1]->sort_order);
        // The second uploaded file was placed at position 1, so it has a higher ID than the first file
        $this->assertGreaterThan($images[1]->id, $images[0]->id);
    }

    public function test_seller_cannot_delete_or_reorder_other_products_image(): void
    {
        $budi = User::where('email', 'budi@kriyadesa.test')->firstOrFail();
        $budiProduct = Product::where('slug', 'guci-terakota-ukir-klasik-60cm')->firstOrFail();
        $budiPrimary = $budiProduct->images()->where('is_primary', true)->firstOrFail();
        $melatiProduct = Product::where('slug', 'pot-terakota-silinder-minimalis-25cm')->firstOrFail();
        $melatiImage = $melatiProduct->images()->firstOrFail();

        $this->actingAs($budi)->put(route('seller.products.update', $budiProduct), [
            'category_id' => $budiProduct->category_id,
            'name' => $budiProduct->name,
            'description' => $budiProduct->description,
            'price' => (int) $budiProduct->price,
            'availability_type' => $budiProduct->availability_type,
            'stock' => $budiProduct->stock,
            'weight_gram' => $budiProduct->weight_gram,
            'length_cm' => $budiProduct->length_cm,
            'width_cm' => $budiProduct->width_cm,
            'height_cm' => $budiProduct->height_cm,
            'max_items_per_crate' => $budiProduct->max_items_per_crate,
            'wooden_crate_fee' => (int) $budiProduct->wooden_crate_fee,
            'is_active' => '1',
            'gallery_order' => ['existing:' . $melatiImage->id, 'existing:' . $budiPrimary->id],
            'delete_image_ids' => [$melatiImage->id],
        ])->assertRedirect(route('seller.products.index'));

        $this->assertDatabaseHas('product_images', ['id' => $melatiImage->id, 'product_id' => $melatiProduct->id]);
        $this->assertDatabaseMissing('product_images', [
            'id' => $melatiImage->id,
            'product_id' => $budiProduct->id,
        ]);
        $this->assertTrue($budiPrimary->fresh()->is_primary);
        $this->assertEquals(1, $budiPrimary->fresh()->sort_order);
    }
}
