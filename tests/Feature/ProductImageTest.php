<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Services\ProductImageProcessor;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\Testing\File;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use DatabaseMigrations;

    public function createApplication()
    {
        $app = parent::createApplication();

        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');
        $app['config']->set('database.connections.sqlite.url', null);
        $app['db']->purge('sqlite');

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_uploads_supported_formats_and_sets_only_the_first_image_as_primary(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($owner);
        $png = $this->makeImage('png', true);

        $response = $this->actingAs($owner)->postJson('/produk/'.$product->id.'/images', [
            'images' => [
                $this->makeImage('jpg'),
                $png,
                $this->makeImage('webp'),
            ],
        ]);

        $response->assertCreated()
            ->assertJsonCount(3, 'images')
            ->assertJsonPath('images.0.is_primary', true)
            ->assertJsonPath('images.1.is_primary', false)
            ->assertJsonPath('images.2.is_primary', false);

        $this->assertDatabaseCount('product_images', 3);
        $this->assertSame(1, $product->images()->where('is_primary', true)->count());

        foreach ($response->json('images') as $image) {
            $record = ProductImage::query()->findOrFail($image['id']);
            $this->assertStringStartsWith('products/'.$product->id.'/', $record->image_path);
            Storage::disk('local')->assertExists($record->image_path);
            $this->assertStringContainsString('/images/'.$record->id.'/content', $image['content_url']);
        }

        $pngRecord = ProductImage::query()->findOrFail($response->json('images.1.id'));
        $content = $this->get($response->json('images.1.content_url'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->streamedContent();
        $decoded = imagecreatefromstring($content);
        $pixel = imagecolorat($decoded, 0, 0);
        $this->assertGreaterThanOrEqual(120, ($pixel >> 24) & 0x7F);
        imagedestroy($decoded);
        $this->assertSame(
            'image/png',
            $this->app->make(ProductImageProcessor::class)->mimeType($pngRecord->image_path, $product->id),
        );
    }

    public function test_upload_rejects_more_than_five_total_images_and_cleans_staged_files(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($owner);

        foreach (range(0, 3) as $order) {
            $this->createImageRecord($product, 'existing-'.$order.'.jpg', $order === 0, $order);
        }

        $response = $this->actingAs($owner)->postJson('/produk/'.$product->id.'/images', [
            'images' => [$this->makeImage('jpg'), $this->makeImage('png')],
        ]);

        $response->assertUnprocessable();
        $this->assertDatabaseCount('product_images', 4);
        $this->assertSame('pending', $product->fresh()->moderation_status);
        $this->assertCount(4, Storage::disk('local')->allFiles());
    }

    public function test_upload_accepts_exactly_five_images_for_an_empty_product(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($owner);

        $response = $this->actingAs($owner)->postJson('/produk/'.$product->id.'/images', [
            'images' => [
                $this->makeImage('jpg'),
                $this->makeImage('png'),
                $this->makeImage('webp'),
                $this->makeImage('jpg'),
                $this->makeImage('png'),
            ],
        ]);

        $response->assertCreated()->assertJsonCount(5, 'images');
        $this->assertDatabaseCount('product_images', 5);
        $this->assertSame(1, $product->images()->where('is_primary', true)->count());
    }

    public function test_upload_on_approved_product_changes_status_and_saves_image(): void
    {
        $owner = User::factory()->create();
        $moderator = User::factory()->create();
        $product = $this->createProduct($owner, 'approved');
        $product->forceFill([
            'moderated_by' => $moderator->id,
            'moderated_at' => now()->subDay(),
        ])->save();

        $response = $this->actingAs($owner)->postJson('/produk/'.$product->id.'/images', [
            'images' => [$this->makeImage('jpg')],
        ]);

        $response->assertCreated()->assertJsonPath('moderation_status', 'pending');
        $image = ProductImage::query()->findOrFail($response->json('images.0.id'));

        $this->assertDatabaseHas('product_images', [
            'id' => $image->id,
            'product_id' => $product->id,
            'is_primary' => true,
        ]);
        $this->assertSame('pending', $product->fresh()->moderation_status);
        Storage::disk('local')->assertExists($image->image_path);
    }

    public function test_gd_resizes_large_images_before_serving_them(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($owner);

        $response = $this->actingAs($owner)->postJson('/produk/'.$product->id.'/images', [
            'images' => [File::image('large.jpg', 1800, 900)],
        ]);

        $response->assertCreated();
        $image = ProductImage::query()->findOrFail($response->json('images.0.id'));
        $content = $this->get($response->json('images.0.content_url'))->assertOk()->streamedContent();
        $dimensions = getimagesizefromstring($content);

        $this->assertSame(1600, $dimensions[0]);
        $this->assertSame(800, $dimensions[1]);
        $this->assertLessThanOrEqual(2 * 1024 * 1024, Storage::disk('local')->size($image->image_path));
    }

    public function test_upload_rejects_oversized_and_undecodable_files_without_changing_status(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($owner, 'approved');

        $this->actingAs($owner)->postJson('/produk/'.$product->id.'/images', [
            'images' => [$this->makeImage('jpg')->size(2049)],
        ])->assertUnprocessable();

        $this->actingAs($owner)->postJson('/produk/'.$product->id.'/images', [
            'images' => [File::createWithContent('broken.jpg', 'not an image')],
        ])->assertUnprocessable();

        $this->actingAs($owner)->postJson('/produk/'.$product->id.'/images', [
            'images' => [File::image('unsupported.gif')],
        ])->assertUnprocessable();

        $this->actingAs($owner)->postJson('/produk/'.$product->id.'/images', [
            'images' => [File::image('too-many-pixels.png', 4001, 3000)],
        ])->assertUnprocessable();

        $this->assertSame('approved', $product->fresh()->moderation_status);
        $this->assertDatabaseCount('product_images', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_replacement_updates_file_and_returns_approved_product_to_pending(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($owner, 'approved');
        $image = $this->createImageRecord($product, 'old.jpg', true, 0);

        $response = $this->actingAs($owner)->putJson(
            '/produk/'.$product->id.'/images/'.$image->id,
            ['image' => $this->makeImage('webp')],
        );

        $response->assertOk()
            ->assertJsonPath('moderation_status', 'pending')
            ->assertJsonPath('image.is_primary', true)
            ->assertJsonPath('cleanup_pending', false);

        $updated = $image->fresh();
        $this->assertNotSame('products/'.$product->id.'/old.jpg', $updated->image_path);
        Storage::disk('local')->assertExists($updated->image_path);
        Storage::disk('local')->assertMissing('products/'.$product->id.'/old.jpg');
        $this->assertSame('pending', $product->fresh()->moderation_status);
    }

    public function test_deleting_primary_image_promotes_another_image_and_changes_moderation(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($owner, 'approved');
        $primary = $this->createImageRecord($product, 'first.jpg', true, 0);
        $secondary = $this->createImageRecord($product, 'second.jpg', false, 1);

        $this->actingAs($owner)
            ->deleteJson('/produk/'.$product->id.'/images/'.$primary->id)
            ->assertOk()
            ->assertJsonPath('moderation_status', 'pending')
            ->assertJsonPath('cleanup_pending', false);

        $this->assertDatabaseMissing('product_images', ['id' => $primary->id]);
        $this->assertTrue($secondary->fresh()->is_primary);
        $this->assertSame(1, $product->images()->where('is_primary', true)->count());
        Storage::disk('local')->assertMissing('products/'.$product->id.'/first.jpg');
    }

    public function test_delete_normalizes_all_primary_flags_by_sort_order_then_id(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($owner);
        $higherSortPrimary = $this->createImageRecord($product, 'higher-sort.jpg', true, 5);
        $lowestIdAtTie = $this->createImageRecord($product, 'tie-low-id.jpg', true, 1);
        $higherIdAtTie = $this->createImageRecord($product, 'tie-high-id.jpg', false, 1);
        $deleted = $this->createImageRecord($product, 'deleted.jpg', false, 7);

        $this->actingAs($owner)
            ->deleteJson('/produk/'.$product->id.'/images/'.$deleted->id)
            ->assertOk();

        $this->assertFalse($higherSortPrimary->fresh()->is_primary);
        $this->assertTrue($lowestIdAtTie->fresh()->is_primary);
        $this->assertFalse($higherIdAtTie->fresh()->is_primary);
        $this->assertSame(1, $product->images()->where('is_primary', true)->count());
    }

    public function test_selecting_a_different_primary_image_returns_approved_product_to_pending(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($owner, 'approved');
        $first = $this->createImageRecord($product, 'first.jpg', true, 0);
        $second = $this->createImageRecord($product, 'second.jpg', false, 1);

        $this->actingAs($owner)
            ->patchJson('/produk/'.$product->id.'/images/'.$second->id.'/primary')
            ->assertOk()
            ->assertJsonPath('moderation_status', 'pending');

        $this->assertFalse($first->fresh()->is_primary);
        $this->assertTrue($second->fresh()->is_primary);
        $this->assertSame(1, $product->images()->where('is_primary', true)->count());
    }

    public function test_rejected_image_change_resets_rejection_metadata_and_pending_stays_pending(): void
    {
        $owner = User::factory()->create();
        $moderator = User::factory()->create();
        $rejected = $this->createProduct($owner, 'rejected');
        $rejected->forceFill([
            'moderated_by' => $moderator->id,
            'moderated_at' => now()->subDay(),
            'rejection_reason' => 'Gambar tidak jelas.',
        ])->save();

        $this->actingAs($owner)->postJson('/produk/'.$rejected->id.'/images', [
            'images' => [$this->makeImage('png')],
        ])->assertCreated()->assertJsonPath('moderation_status', 'pending');

        $this->assertDatabaseHas('products', [
            'id' => $rejected->id,
            'moderation_status' => 'pending',
            'rejection_reason' => null,
            'moderated_by' => null,
            'moderated_at' => null,
        ]);

        $pending = $this->createProduct($owner, 'pending');
        $this->actingAs($owner)->postJson('/produk/'.$pending->id.'/images', [
            'images' => [$this->makeImage('jpg')],
        ])->assertCreated()->assertJsonPath('moderation_status', 'pending');

        $this->assertSame('pending', $pending->fresh()->moderation_status);
    }

    public function test_database_failure_rolls_back_image_and_cleans_new_file_without_status_change(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($owner, 'approved');
        Event::listen('eloquent.creating: '.ProductImage::class, function (): void {
            throw new RuntimeException('Simulated image row failure.');
        });

        $this->actingAs($owner)->postJson('/produk/'.$product->id.'/images', [
            'images' => [$this->makeImage('jpg')],
        ])->assertServerError();

        $this->assertSame('approved', $product->fresh()->moderation_status);
        $this->assertDatabaseCount('product_images', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_false_storage_put_cleans_a_partial_file_without_changing_database_or_status(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($owner, 'approved');
        $disk = \Mockery::mock();
        $disk->shouldReceive('put')->once()->andReturn(false);
        $disk->shouldReceive('exists')->twice()->andReturn(true, false);
        $disk->shouldReceive('delete')->once()->andReturn(true);
        Storage::shouldReceive('disk')->with('local')->twice()->andReturn($disk);

        $this->actingAs($owner)->postJson('/produk/'.$product->id.'/images', [
            'images' => [$this->makeImage('jpg')],
        ])->assertServerError();

        $this->assertSame('approved', $product->fresh()->moderation_status);
        $this->assertDatabaseCount('product_images', 0);
    }

    public function test_false_storage_put_logs_an_orphan_when_partial_file_cleanup_fails(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($owner, 'approved');
        $disk = \Mockery::mock();
        $disk->shouldReceive('put')->once()->andReturn(false);
        $disk->shouldReceive('exists')->once()->andReturn(true);
        $disk->shouldReceive('delete')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('local')->twice()->andReturn($disk);
        Log::spy();

        $this->actingAs($owner)->postJson('/produk/'.$product->id.'/images', [
            'images' => [$this->makeImage('jpg')],
        ])->assertServerError();

        Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context) use ($product): bool {
            return str_contains($message, 'yatim')
                && $context['product_id'] === $product->id
                && str_starts_with($context['path'], 'products/'.$product->id.'/');
        });
        $this->assertSame('approved', $product->fresh()->moderation_status);
        $this->assertDatabaseCount('product_images', 0);
    }

    public function test_failed_old_file_cleanup_keeps_database_change_and_logs_orphan(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($owner, 'approved');
        $image = $this->createImageRecord($product, 'old.jpg', true, 0);

        $processor = \Mockery::mock(ProductImageProcessor::class)->makePartial();
        $processor->shouldReceive('delete')->once()->with($image->image_path, $product->id)->andReturn(false);
        $this->app->instance(ProductImageProcessor::class, $processor);
        Log::shouldReceive('warning')->once()->withArgs(function (string $message, array $context) use ($product, $image): bool {
            return str_contains($message, 'yatim')
                && $context['product_id'] === $product->id
                && $context['image_id'] === $image->id;
        });

        $response = $this->actingAs($owner)->putJson(
            '/produk/'.$product->id.'/images/'.$image->id,
            ['image' => $this->makeImage('png')],
        );

        $response->assertOk()
            ->assertJsonPath('moderation_status', 'pending')
            ->assertJsonPath('cleanup_pending', true);

        $this->assertNotSame('products/'.$product->id.'/old.jpg', $image->fresh()->image_path);
        $this->assertSame('pending', $product->fresh()->moderation_status);
    }

    public function test_guest_owner_and_admin_image_content_access_obeys_product_status(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $approved = $this->createProduct($owner, 'approved');
        $pending = $this->createProduct($owner, 'pending');
        $rejected = $this->createProduct($owner, 'rejected');
        $approvedImage = $this->createImageRecord($approved, 'approved.jpg', true, 0);
        $pendingImage = $this->createImageRecord($pending, 'pending.jpg', true, 0);
        $rejectedImage = $this->createImageRecord($rejected, 'rejected.jpg', true, 0);

        $approvedResponse = $this->get('/produk/'.$approved->id.'/images/'.$approvedImage->id.'/content')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Type', 'image/jpeg');
        $this->assertEqualsCanonicalizing(
            ['private', 'no-store'],
            array_map('trim', explode(',', strtolower($approvedResponse->headers->get('Cache-Control')))),
        );

        $this->get('/produk/'.$pending->id.'/images/'.$pendingImage->id.'/content')->assertNotFound();
        $this->get('/produk/'.$rejected->id.'/images/'.$rejectedImage->id.'/content')->assertNotFound();

        $this->actingAs($otherUser)
            ->get('/produk/'.$pending->id.'/images/'.$pendingImage->id.'/content')
            ->assertNotFound();

        $this->actingAs($owner)
            ->get('/produk/'.$pending->id.'/images/'.$pendingImage->id.'/content')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/produk/'.$pending->id.'/images/'.$pendingImage->id.'/content')
            ->assertOk();
        $this->actingAs($admin)
            ->get('/produk/'.$rejected->id.'/images/'.$rejectedImage->id.'/content')
            ->assertOk();
    }

    public function test_mutations_require_owner_and_soft_deleted_products_keep_image_files(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $product = $this->createProduct($owner, 'approved');
        $image = $this->createImageRecord($product, 'kept.jpg', true, 0);
        $otherProduct = $this->createProduct($owner);
        $otherImage = $this->createImageRecord($otherProduct, 'belongs-elsewhere.jpg', true, 0);
        $upload = $this->makeImage('jpg');

        $this->postJson('/produk/'.$product->id.'/images', [
            'images' => [$upload],
        ])->assertUnauthorized();

        $this->putJson('/produk/'.$product->id.'/images/'.$image->id, [
            'image' => $this->makeImage('png'),
        ])->assertUnauthorized();

        $this->patchJson('/produk/'.$product->id.'/images/'.$image->id.'/primary')
            ->assertUnauthorized();

        $this->deleteJson('/produk/'.$product->id.'/images/'.$image->id)
            ->assertUnauthorized();

        $this->actingAs($otherUser)->postJson('/produk/'.$product->id.'/images', [
            'images' => [$upload],
        ])->assertForbidden();

        $this->actingAs($otherUser)->putJson('/produk/'.$product->id.'/images/'.$image->id, [
            'image' => $this->makeImage('png'),
        ])->assertForbidden();

        $this->actingAs($otherUser)
            ->deleteJson('/produk/'.$product->id.'/images/'.$image->id)
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->patchJson('/produk/'.$product->id.'/images/'.$image->id.'/primary')
            ->assertForbidden();

        $this->actingAs($owner)
            ->deleteJson('/produk/'.$product->id.'/images/'.$otherImage->id)
            ->assertNotFound();

        $this->assertDatabaseCount('product_images', 2);
        $this->assertSame('approved', $product->fresh()->moderation_status);

        $this->actingAs($owner)->deleteJson('/produk/'.$product->id)->assertNoContent();

        $this->assertDatabaseHas('product_images', ['id' => $image->id]);
        Storage::disk('local')->assertExists($image->image_path);
        $this->get('/produk/'.$product->id.'/images/'.$image->id.'/content')->assertNotFound();
    }

    public function test_cross_product_image_ids_are_rejected_without_database_or_storage_changes(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($owner, 'approved');
        $otherProduct = $this->createProduct($owner, 'approved');
        $ownImage = $this->createImageRecord($product, 'own.jpg', true, 0);
        $foreignImage = $this->createImageRecord($otherProduct, 'foreign.jpg', true, 0);
        $filesBefore = Storage::disk('local')->allFiles();

        $this->actingAs($owner)
            ->get('/produk/'.$product->id.'/images/'.$foreignImage->id.'/content')
            ->assertNotFound();

        $this->actingAs($owner)->putJson(
            '/produk/'.$product->id.'/images/'.$foreignImage->id,
            ['image' => $this->makeImage('png')],
        )->assertNotFound();

        $this->actingAs($owner)
            ->patchJson('/produk/'.$product->id.'/images/'.$foreignImage->id.'/primary')
            ->assertNotFound();

        $this->assertDatabaseCount('product_images', 2);
        $this->assertDatabaseHas('product_images', [
            'id' => $ownImage->id,
            'product_id' => $product->id,
            'is_primary' => true,
        ]);
        $this->assertDatabaseHas('product_images', [
            'id' => $foreignImage->id,
            'product_id' => $otherProduct->id,
            'is_primary' => true,
        ]);
        $this->assertSame('approved', $product->fresh()->moderation_status);
        $this->assertSame('approved', $otherProduct->fresh()->moderation_status);
        $this->assertSame($filesBefore, Storage::disk('local')->allFiles());
    }

    public function test_force_deleting_product_cleans_image_records_and_files_after_database_delete(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($owner);
        $image = $this->createImageRecord($product, 'permanent.jpg', true, 0);

        $product->forceDelete();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseMissing('product_images', ['id' => $image->id]);
        Storage::disk('local')->assertMissing($image->image_path);
    }

    private function createProduct(User $owner, string $status = 'pending'): Product
    {
        $category = Category::query()->create([
            'name' => 'Kategori '.Str::random(5),
            'slug' => 'kategori-'.Str::lower(Str::random(8)),
            'is_active' => true,
        ]);

        $product = $owner->products()->make([
            'category_id' => $category->id,
            'name' => 'Produk '.Str::random(5),
            'slug' => 'produk-'.Str::lower(Str::random(8)),
            'description' => 'Produk untuk pengujian gambar.',
            'price' => 100000,
            'condition' => 'bekas_baik',
        ]);
        $product->forceFill(['moderation_status' => $status]);
        $product->save();

        return $product;
    }

    private function createImageRecord(Product $product, string $name, bool $primary, int $sortOrder): ProductImage
    {
        $path = 'products/'.$product->id.'/'.$name;
        Storage::disk('local')->put($path, $this->imageBytes('jpg'));

        return $product->images()->create([
            'image_path' => $path,
            'is_primary' => $primary,
            'sort_order' => $sortOrder,
        ]);
    }

    private function makeImage(string $extension, bool $transparent = false): File
    {
        return File::createWithContent($extension.'.'.$extension, $this->imageBytes($extension, $transparent));
    }

    private function imageBytes(string $extension, bool $transparent = false): string
    {
        $image = imagecreatetruecolor(24, 24);

        if ($extension === 'png' && $transparent) {
            imagealphablending($image, false);
            imagesavealpha($image, true);
            $color = imagecolorallocatealpha($image, 40, 120, 220, 127);
        } else {
            $color = imagecolorallocate($image, 40, 120, 220);
        }

        imagefill($image, 0, 0, $color);
        ob_start();

        match ($extension) {
            'jpg', 'jpeg' => imagejpeg($image, null, 90),
            'png' => imagepng($image),
            'webp' => imagewebp($image, null, 90),
        };

        $bytes = ob_get_clean();
        imagedestroy($image);

        return $bytes;
    }
}
