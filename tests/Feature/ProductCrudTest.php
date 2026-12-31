<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductCrudTest extends TestCase
{
    use RefreshDatabase;

    /** Pakai SQLite in-memory, terlepas dari konfigurasi database lokal. */
    public function createApplication()
    {
        $app = parent::createApplication();

        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');
        $app['config']->set('database.connections.sqlite.url', null);
        $app['db']->purge('sqlite');

        return $app;
    }

    public function test_authenticated_user_can_create_product_with_pending_status(): void
    {
        $user = User::factory()->create();
        $category = $this->createCategory();

        $response = $this->actingAs($user)->postJson('/produk', [
            'category_id' => $category->id,
            'name' => 'Kalkulator Teknik',
            'description' => 'Kondisi baik dan siap digunakan.',
            'price' => 125000,
            'condition' => 'bekas_baik',
        ]);

        $response->assertCreated()
            ->assertJsonPath('moderation_status', 'pending')
            ->assertJsonPath('availability_status', 'available');

        $this->assertDatabaseHas('products', [
            'id' => $response->json('id'),
            'user_id' => $user->id,
            'category_id' => $category->id,
            'moderation_status' => 'pending',
            'availability_status' => 'available',
        ]);
    }

    public function test_user_can_view_approved_product(): void
    {
        $owner = User::factory()->create();
        $category = $this->createCategory();
        $approved = $this->createProduct($owner, $category, [
            'moderation_status' => 'approved',
        ]);
        $this->createProduct($owner, $category, [
            'name' => 'Produk yang masih menunggu',
            'slug' => 'produk-menunggu',
            'moderation_status' => 'pending',
        ]);

        $this->getJson('/produk')
            ->assertOk()
            ->assertJsonFragment(['id' => $approved->id, 'name' => $approved->name])
            ->assertJsonMissing(['name' => 'Produk yang masih menunggu']);

        $this->getJson('/produk/'.$approved->id)
            ->assertOk()
            ->assertJsonPath('id', $approved->id)
            ->assertJsonPath('moderation_status', 'approved');

        $this->assertDatabaseHas('products', [
            'id' => $approved->id,
            'moderation_status' => 'approved',
        ]);
    }

    public function test_user_can_edit_owned_product_and_database_is_updated(): void
    {
        $user = User::factory()->create();
        $category = $this->createCategory();
        $product = $this->createProduct($user, $category);

        $this->actingAs($user)
            ->patchJson('/produk/'.$product->id, [
                'name' => 'Kalkulator Diperbarui',
                'description' => 'Deskripsi baru.',
                'price' => 175000,
            ])
            ->assertOk()
            ->assertJsonPath('name', 'Kalkulator Diperbarui');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'user_id' => $user->id,
            'name' => 'Kalkulator Diperbarui',
            'description' => 'Deskripsi baru.',
            'price' => 175000,
        ]);
    }

    public function test_user_cannot_edit_or_delete_another_users_product(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $product = $this->createProduct($owner, $this->createCategory());

        $this->actingAs($otherUser)
            ->patchJson('/produk/'.$product->id, ['name' => 'Tidak boleh diubah'])
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->deleteJson('/produk/'.$product->id)
            ->assertForbidden();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'user_id' => $owner->id,
            'name' => $product->name,
            'deleted_at' => null,
        ]);
    }

    public function test_approved_product_stays_approved_after_each_supported_edit(): void
    {
        $user = User::factory()->create();
        $category = $this->createCategory('Kategori Awal');
        $newCategory = $this->createCategory('Kategori Baru');
        $product = $this->createProduct($user, $category, [
            'moderation_status' => 'approved',
        ]);

        $changes = [
            ['name' => 'Nama Baru'],
            ['description' => 'Deskripsi baru untuk produk approved.'],
            ['price' => 220000],
            ['category_id' => $newCategory->id],
            ['condition' => 'bekas_seperti_baru'],
        ];

        foreach ($changes as $change) {
            $this->actingAs($user)
                ->patchJson('/produk/'.$product->id, $change)
                ->assertOk()
                ->assertJsonPath('moderation_status', 'approved');

            $this->assertDatabaseHas('products', [
                'id' => $product->id,
                ...$change,
                'moderation_status' => 'approved',
            ]);
        }
    }

    public function test_editing_rejected_product_resets_status_and_rejection_metadata(): void
    {
        $user = User::factory()->create();
        $moderator = User::factory()->create();
        $product = $this->createProduct($user, $this->createCategory(), [
            'moderation_status' => 'rejected',
            'moderated_by' => $moderator->id,
            'moderated_at' => now()->subDay(),
            'rejection_reason' => 'Foto kurang jelas.',
        ]);

        $this->actingAs($user)
            ->patchJson('/produk/'.$product->id, ['description' => 'Deskripsi hasil perbaikan.'])
            ->assertOk()
            ->assertJsonPath('moderation_status', 'pending');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'description' => 'Deskripsi hasil perbaikan.',
            'moderation_status' => 'pending',
            'rejection_reason' => null,
            'moderated_by' => null,
            'moderated_at' => null,
        ]);
    }

    public function test_editing_pending_product_keeps_pending_status(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct($user, $this->createCategory(), [
            'moderation_status' => 'pending',
        ]);

        $this->actingAs($user)
            ->patchJson('/produk/'.$product->id, ['price' => 99000])
            ->assertOk()
            ->assertJsonPath('moderation_status', 'pending');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'price' => 99000,
            'moderation_status' => 'pending',
        ]);
    }

    public function test_deleting_owned_product_uses_soft_delete(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct($user, $this->createCategory());

        $this->actingAs($user)
            ->deleteJson('/produk/'.$product->id)
            ->assertNoContent();

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertNull(Product::query()->find($product->id));
        $this->assertNotNull(Product::withTrashed()->find($product->id));
    }

    public function test_guest_cannot_create_edit_or_delete_products(): void
    {
        $owner = User::factory()->create();
        $category = $this->createCategory();
        $product = $this->createProduct($owner, $category);

        $this->postJson('/produk', [
            'category_id' => $category->id,
            'name' => 'Produk guest',
            'description' => 'Tidak boleh tersimpan.',
            'price' => 10000,
            'condition' => 'baru',
        ])->assertUnauthorized();

        $this->patchJson('/produk/'.$product->id, ['name' => 'Tidak boleh berubah'])
            ->assertUnauthorized();

        $this->deleteJson('/produk/'.$product->id)
            ->assertUnauthorized();

        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => $product->name,
            'deleted_at' => null,
        ]);
    }

    private function createCategory(string $name = 'Kategori Uji'): Category
    {
        return Category::query()->create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'is_active' => true,
        ]);
    }

    private function createProduct(User $owner, Category $category, array $overrides = []): Product
    {
        $attributes = array_merge([
            'category_id' => $category->id,
            'name' => 'Produk Uji',
            'slug' => 'produk-uji-'.Str::lower(Str::random(8)),
            'description' => 'Deskripsi produk uji.',
            'price' => 125000,
            'condition' => 'bekas_baik',
        ], $overrides);

        $product = $owner->products()->make($attributes);
        $product->forceFill(array_intersect_key($overrides, array_flip([
            'moderation_status',
            'moderated_by',
            'moderated_at',
            'rejection_reason',
            'availability_status',
        ])));
        $product->save();

        return $product;
    }
}
