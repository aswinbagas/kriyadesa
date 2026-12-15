<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicStorageRouteTest extends TestCase
{
    public function test_serves_seeded_and_uploaded_public_files_and_blocks_traversal(): void
    {
        Storage::fake('public');

        // 1. Seeded SVG is served lazily from storage/seed-public with proper MIME type
        $seedResponse = $this->get('/storage/seed/products/guci-terakota-ukir-klasik-60cm.svg');
        $seedResponse->assertOk();
        $this->assertStringContainsString('image/svg+xml', (string) $seedResponse->headers->get('Content-Type'));
        Storage::disk('public')->assertExists('seed/products/guci-terakota-ukir-klasik-60cm.svg');

        // 2. Newly uploaded product image on public disk is served
        $file = UploadedFile::fake()->image('gerabah.jpg');
        $path = $file->store('products', 'public');
        $uploadResponse = $this->get('/storage/' . $path);
        $uploadResponse->assertOk();
        $this->assertStringContainsString('image/jpeg', (string) $uploadResponse->headers->get('Content-Type'));

        // 3. Traversal and dotfiles are blocked
        $this->get('/storage/../.env')->assertNotFound();
        $this->get('/storage/.kriyadesa-seeded')->assertNotFound();
        $this->get('/storage/products/.hidden.jpg')->assertNotFound();
    }
}
