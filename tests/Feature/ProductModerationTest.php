<?php

namespace Tests\Feature;

use App\Models\CampusLocation;
use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class ProductModerationTest extends TestCase
{
    use RefreshDatabase;

    /** Pakai SQLite in-memory tanpa menyentuh database lokal. */
    public function createApplication()
    {
        $app = parent::createApplication();

        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');
        $app['config']->set('database.connections.sqlite.url', null);
        $app['db']->purge('sqlite');

        return $app;
    }

    public function test_admin_can_approve_pending_product_and_store_moderation_metadata(): void
    {
        $now = $this->freezeModerationTime();
        $admin = $this->userWithRole('admin');
        $product = $this->createProduct(['availability_status' => 'reserved']);

        $this->actingAs($admin)
            ->patchJson("/admin/produk/{$product->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.moderation_status', 'approved')
            ->assertJsonPath('data.moderated_by', $admin->id)
            ->assertJsonPath('data.moderated_at', $now->toIso8601String())
            ->assertJsonPath('data.rejection_reason', null)
            ->assertJsonPath('data.availability_status', 'reserved');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'moderation_status' => 'approved',
            'moderated_by' => $admin->id,
            'moderated_at' => $now->toDateTimeString(),
            'rejection_reason' => null,
            'availability_status' => 'reserved',
        ]);
    }

    public function test_admin_can_reject_pending_product_and_trim_reason(): void
    {
        $now = $this->freezeModerationTime();
        $admin = $this->userWithRole('admin');
        $product = $this->createProduct();

        $this->actingAs($admin)
            ->patchJson("/admin/produk/{$product->id}/reject", [
                'rejection_reason' => '  Foto produk kurang jelas.  ',
            ])
            ->assertOk()
            ->assertJsonPath('data.moderation_status', 'rejected')
            ->assertJsonPath('data.moderated_by', $admin->id)
            ->assertJsonPath('data.moderated_at', $now->toIso8601String())
            ->assertJsonPath('data.rejection_reason', 'Foto produk kurang jelas.')
            ->assertJsonPath('data.availability_status', 'available');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'moderation_status' => 'rejected',
            'moderated_by' => $admin->id,
            'moderated_at' => $now->toDateTimeString(),
            'rejection_reason' => 'Foto produk kurang jelas.',
            'availability_status' => 'available',
        ]);
    }

    public function test_invalid_rejection_reasons_do_not_change_product(): void
    {
        $admin = $this->userWithRole('admin');
        $invalidPayloads = [
            [],
            ['rejection_reason' => ''],
            ['rejection_reason' => " \t\n  "],
            ['rejection_reason' => str_repeat('x', 1001)],
        ];

        foreach ($invalidPayloads as $payload) {
            $product = $this->createProduct();

            $this->actingAs($admin)
                ->patchJson("/admin/produk/{$product->id}/reject", $payload)
                ->assertUnprocessable()
                ->assertJsonValidationErrors('rejection_reason');

            $this->assertDatabaseHas('products', [
                'id' => $product->id,
                'moderation_status' => 'pending',
                'moderated_by' => null,
                'moderated_at' => null,
                'rejection_reason' => null,
                'availability_status' => 'available',
            ]);
        }
    }

    public function test_guest_user_and_developer_cannot_moderate_products(): void
    {
        $product = $this->createProduct();

        $this->patchJson("/admin/produk/{$product->id}/approve")->assertUnauthorized();

        foreach (['user', 'developer'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->patchJson("/admin/produk/{$product->id}/approve")
                ->assertForbidden();
        }

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'moderation_status' => 'pending',
            'moderated_by' => null,
            'moderated_at' => null,
        ]);
    }

    public function test_products_not_pending_cannot_be_moderated_again(): void
    {
        $admin = $this->userWithRole('admin');

        foreach (['approved', 'rejected'] as $status) {
            $product = $this->createProduct([
                'moderation_status' => $status,
                'moderated_by' => User::factory()->create()->id,
                'moderated_at' => now()->subDay(),
                'rejection_reason' => $status === 'rejected' ? 'Alasan sebelumnya.' : null,
            ]);
            $original = $product->only([
                'moderation_status',
                'moderated_by',
                'moderated_at',
                'rejection_reason',
                'availability_status',
            ]);

            $this->actingAs($admin)
                ->patchJson("/admin/produk/{$product->id}/approve")
                ->assertConflict();

            $freshProduct = $product->fresh();
            $this->assertSame($original['moderation_status'], $freshProduct->moderation_status);
            $this->assertSame($original['moderated_by'], $freshProduct->moderated_by);
            $this->assertEquals($original['moderated_at'], $freshProduct->moderated_at);
            $this->assertSame($original['rejection_reason'], $freshProduct->rejection_reason);
            $this->assertSame($original['availability_status'], $freshProduct->availability_status);
        }
    }

    public function test_moderation_rejects_client_controlled_fields_without_changes(): void
    {
        $admin = $this->userWithRole('admin');
        $product = $this->createProduct();
        $spoofed = [
            'moderation_status' => 'approved',
            'moderated_by' => $admin->id,
            'moderated_at' => now()->toIso8601String(),
            'availability_status' => 'sold_out',
        ];

        $this->actingAs($admin)
            ->patchJson("/admin/produk/{$product->id}/approve", $spoofed)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('request');

        $this->actingAs($admin)
            ->patchJson("/admin/produk/{$product->id}/reject", [
                'rejection_reason' => 'Tidak sesuai.',
                ...$spoofed,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('request');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'moderation_status' => 'pending',
            'moderated_by' => null,
            'moderated_at' => null,
            'rejection_reason' => null,
            'availability_status' => 'available',
        ]);
    }

    public function test_active_cod_transactions_block_moderation_without_changing_data(): void
    {
        $this->freezeModerationTime();
        $admin = $this->userWithRole('admin');
        $product = $this->createProduct();
        $transaction = $this->createTransaction($product, [
            'status' => 'pending',
            'expires_at' => now('UTC')->addMinute(),
        ]);

        $this->actingAs($admin)
            ->patchJson("/admin/produk/{$product->id}/approve")
            ->assertConflict();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'moderation_status' => 'pending',
            'availability_status' => 'available',
        ]);
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'pending',
        ]);
    }

    public function test_expired_accepted_cod_without_both_checkins_does_not_block_moderation(): void
    {
        $this->freezeModerationTime();
        $admin = $this->userWithRole('admin');
        $product = $this->createProduct();
        $transaction = $this->createTransaction($product, [
            'status' => 'accepted',
            'expires_at' => now('UTC')->subMinute(),
        ]);

        $this->actingAs($admin)
            ->patchJson("/admin/produk/{$product->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.moderation_status', 'approved');

        $this->assertSame('accepted', $transaction->fresh()->status);
        $this->assertSame('available', $product->fresh()->availability_status);
    }

    public function test_both_checkins_keep_expired_check_in_transaction_active_for_moderation(): void
    {
        $this->freezeModerationTime();
        $admin = $this->userWithRole('admin');
        $product = $this->createProduct(['availability_status' => 'reserved']);
        $transaction = $this->createTransaction($product, [
            'status' => 'check_in',
            'expires_at' => now('UTC')->subMinute(),
            'buyer_checked_in_at' => now('UTC')->subHours(2),
            'seller_checked_in_at' => now('UTC')->subHour(),
        ]);

        $this->actingAs($admin)
            ->patchJson("/admin/produk/{$product->id}/reject", ['rejection_reason' => 'Tidak sesuai.'])
            ->assertConflict();

        $this->assertSame('pending', $product->fresh()->moderation_status);
        $this->assertSame('reserved', $product->fresh()->availability_status);
        $this->assertSame('check_in', $transaction->fresh()->status);
    }

    public function test_database_failure_rolls_back_moderation_changes(): void
    {
        $admin = $this->userWithRole('admin');
        $product = $this->createProduct();

        Event::listen('eloquent.updating: '.Product::class, function (): void {
            throw new RuntimeException('Simulated moderation write failure.');
        });

        $this->actingAs($admin)
            ->patchJson("/admin/produk/{$product->id}/approve")
            ->assertServerError();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'moderation_status' => 'pending',
            'moderated_by' => null,
            'moderated_at' => null,
            'availability_status' => 'available',
        ]);
    }

    private function freezeModerationTime(): CarbonImmutable
    {
        $now = CarbonImmutable::parse('2027-02-01T12:00:00+00:00');
        $this->travelTo($now);

        return $now;
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    private function createProduct(array $overrides = []): Product
    {
        $suffix = Str::lower(Str::random(8));
        $category = Category::query()->create([
            'name' => 'Kategori Moderasi '.$suffix,
            'slug' => 'kategori-moderasi-'.$suffix,
            'is_active' => true,
        ]);
        $owner = User::factory()->create();
        $product = $owner->products()->make([
            'category_id' => $category->id,
            'name' => 'Produk Moderasi '.$suffix,
            'slug' => 'produk-moderasi-'.$suffix,
            'description' => 'Produk untuk pengujian moderasi.',
            'price' => 125000,
            'condition' => 'bekas_baik',
        ]);
        $product->forceFill(array_merge([
            'moderation_status' => 'pending',
            'availability_status' => 'available',
            'moderated_by' => null,
            'moderated_at' => null,
            'rejection_reason' => null,
        ], $overrides))->save();

        return $product;
    }

    private function createTransaction(Product $product, array $overrides = []): Transaction
    {
        $buyer = User::factory()->create();
        $location = CampusLocation::query()->create([
            'name' => 'Safe Zone Moderasi '.Str::lower(Str::random(8)),
            'description' => 'Lokasi uji moderasi.',
            'is_active' => true,
        ]);
        $transaction = new Transaction([
            'product_id' => $product->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => now('UTC')->addDay(),
        ]);
        $transaction->forceFill(array_merge([
            'transaction_code' => 'COD-'.Str::upper(substr(str_replace('-', '', (string) Str::uuid()), 0, 26)),
            'buyer_id' => $buyer->id,
            'seller_id' => $product->user_id,
            'agreed_price' => $product->price,
            'status' => 'pending',
            'expires_at' => now('UTC')->addHours(24),
        ], $overrides))->save();

        return $transaction;
    }
}
