<?php

namespace Tests\Feature;

use App\Models\CampusLocation;
use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TransactionHistoryTest extends TestCase
{
    use RefreshDatabase;

    /** Gunakan SQLite in-memory agar tidak menyentuh database lokal. */
    public function createApplication()
    {
        $app = parent::createApplication();

        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');
        $app['config']->set('database.connections.sqlite.url', null);
        $app['db']->purge('sqlite');

        return $app;
    }

    public function test_buyer_can_see_transactions_as_buyer_and_seller(): void
    {
        $user = User::factory()->create();
        $bought = $this->createTransaction($user, User::factory()->create());
        $sold = $this->createTransaction(User::factory()->create(), $user);

        $response = $this->actingAs($user)->getJson('/transaksi-cod/riwayat')->assertOk();

        $this->assertEqualsCanonicalizing(
            [$bought->id, $sold->id],
            collect($response->json('data'))->pluck('id')->all(),
        );
        $this->assertSame(
            ['seller', 'buyer'],
            collect($response->json('data'))->pluck('viewer_role')->all(),
        );
    }

    public function test_seller_can_see_transaction_as_seller(): void
    {
        $seller = User::factory()->create();
        $transaction = $this->createTransaction(User::factory()->create(), $seller);

        $this->actingAs($seller)->getJson('/transaksi-cod/riwayat')
            ->assertOk()
            ->assertJsonPath('data.0.id', $transaction->id)
            ->assertJsonPath('data.0.viewer_role', 'seller');
    }

    public function test_history_contains_every_transaction_status(): void
    {
        $buyer = User::factory()->create();
        $statuses = ['pending', 'accepted', 'check_in', 'completed', 'rejected', 'cancelled', 'expired'];

        foreach ($statuses as $status) {
            $this->createTransaction($buyer, User::factory()->create(), ['status' => $status]);
        }

        $response = $this->actingAs($buyer)->getJson('/transaksi-cod/riwayat')->assertOk();

        $this->assertEqualsCanonicalizing($statuses, collect($response->json('data'))->pluck('status')->all());
        $this->assertSame(7, $response->json('total'));
    }

    public function test_user_cannot_see_unrelated_transactions_or_details(): void
    {
        $transaction = $this->createTransaction(User::factory()->create(), User::factory()->create());
        $other = User::factory()->create();

        $this->actingAs($other)->getJson('/transaksi-cod/riwayat')
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->actingAs($other)->getJson("/transaksi-cod/riwayat/{$transaction->id}")->assertNotFound();
    }

    public function test_user_history_filters_status_and_active_or_history_scope(): void
    {
        $buyer = User::factory()->create();
        $pending = $this->createTransaction($buyer, User::factory()->create(), ['status' => 'pending']);
        $completed = $this->createTransaction($buyer, User::factory()->create(), ['status' => 'completed']);

        $this->actingAs($buyer)->getJson('/transaksi-cod/riwayat?status=pending')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pending->id);

        $this->actingAs($buyer)->getJson('/transaksi-cod/riwayat?scope=active')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'pending');

        $this->actingAs($buyer)->getJson('/transaksi-cod/riwayat?scope=history')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $completed->id);
    }

    public function test_pending_transaction_with_future_expiry_is_active(): void
    {
        $now = $this->freezeHistoryTime();
        $buyer = User::factory()->create();
        $transaction = $this->createTransaction($buyer, User::factory()->create(), [
            'status' => 'pending',
            'expires_at' => $now->addMinute(),
        ]);

        $this->actingAs($buyer)->getJson('/transaksi-cod/riwayat?scope=active')
            ->assertOk()
            ->assertJsonPath('data.0.id', $transaction->id);
    }

    public function test_pending_transaction_with_expired_deadline_is_history(): void
    {
        $now = $this->freezeHistoryTime();
        $buyer = User::factory()->create();
        $transaction = $this->createTransaction($buyer, User::factory()->create(), [
            'status' => 'pending',
            'expires_at' => $now->subMinute(),
        ]);

        $this->actingAs($buyer)->getJson('/transaksi-cod/riwayat?scope=history')
            ->assertOk()
            ->assertJsonPath('data.0.id', $transaction->id);
    }

    public function test_accepted_transaction_expired_without_checkins_is_history(): void
    {
        $now = $this->freezeHistoryTime();
        $buyer = User::factory()->create();
        $transaction = $this->createTransaction($buyer, User::factory()->create(), [
            'status' => 'accepted',
            'expires_at' => $now->subMinute(),
        ]);

        $this->actingAs($buyer)->getJson('/transaksi-cod/riwayat?scope=history')
            ->assertOk()
            ->assertJsonPath('data.0.id', $transaction->id);
    }

    public function test_expired_check_in_with_only_buyer_checkin_is_history(): void
    {
        $now = $this->freezeHistoryTime();
        $buyer = User::factory()->create();
        $transaction = $this->createTransaction($buyer, User::factory()->create(), [
            'status' => 'check_in',
            'expires_at' => $now->subMinute(),
            'buyer_checked_in_at' => $now->subHours(2),
        ]);

        $this->actingAs($buyer)->getJson('/transaksi-cod/riwayat?scope=history')
            ->assertOk()
            ->assertJsonPath('data.0.id', $transaction->id);
    }

    public function test_expired_check_in_with_only_seller_checkin_is_history(): void
    {
        $now = $this->freezeHistoryTime();
        $buyer = User::factory()->create();
        $transaction = $this->createTransaction($buyer, User::factory()->create(), [
            'status' => 'check_in',
            'expires_at' => $now->subMinute(),
            'seller_checked_in_at' => $now->subHours(2),
        ]);

        $this->actingAs($buyer)->getJson('/transaksi-cod/riwayat?scope=history')
            ->assertOk()
            ->assertJsonPath('data.0.id', $transaction->id);
    }

    public function test_expired_check_in_with_both_checkins_remains_active(): void
    {
        $now = $this->freezeHistoryTime();
        $buyer = User::factory()->create();
        $transaction = $this->createTransaction($buyer, User::factory()->create(), [
            'status' => 'check_in',
            'expires_at' => $now->subMinute(),
            'buyer_checked_in_at' => $now->subHours(2),
            'seller_checked_in_at' => $now->subHours(1),
        ]);

        $this->actingAs($buyer)->getJson('/transaksi-cod/riwayat?scope=active')
            ->assertOk()
            ->assertJsonPath('data.0.id', $transaction->id);
    }

    public function test_accepted_transaction_with_future_expiry_is_active(): void
    {
        $now = $this->freezeHistoryTime();
        $buyer = User::factory()->create();
        $transaction = $this->createTransaction($buyer, User::factory()->create(), [
            'status' => 'accepted',
            'expires_at' => $now->addMinute(),
        ]);

        $this->actingAs($buyer)->getJson('/transaksi-cod/riwayat?scope=active')
            ->assertOk()
            ->assertJsonPath('data.0.id', $transaction->id);
    }

    public function test_status_and_scope_filters_are_combined_with_and(): void
    {
        $now = $this->freezeHistoryTime();
        $buyer = User::factory()->create();
        $completed = $this->createTransaction($buyer, User::factory()->create(), [
            'status' => 'completed',
        ]);
        $this->createTransaction($buyer, User::factory()->create(), [
            'status' => 'pending',
            'expires_at' => $now->addMinute(),
        ]);

        $this->actingAs($buyer)->getJson('/transaksi-cod/riwayat?status=completed&scope=history')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $completed->id);
    }

    public function test_conflicting_status_and_scope_filters_return_no_transactions(): void
    {
        $this->freezeHistoryTime();
        $buyer = User::factory()->create();
        $this->createTransaction($buyer, User::factory()->create(), ['status' => 'completed']);
        $this->createTransaction($buyer, User::factory()->create(), [
            'status' => 'pending',
            'expires_at' => now()->addMinute(),
        ]);

        $this->actingAs($buyer)->getJson('/transaksi-cod/riwayat?status=completed&scope=active')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('total', 0);
    }

    public function test_invalid_history_status_filter_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/transaksi-cod/riwayat?status=unknown')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_user_history_is_paginated_and_sorted_newest_first(): void
    {
        $buyer = User::factory()->create();
        $transactions = [];

        for ($index = 0; $index < 5; $index++) {
            $transactions[] = $this->createTransaction($buyer, User::factory()->create());
        }

        $response = $this->actingAs($buyer)->getJson('/transaksi-cod/riwayat?per_page=2')->assertOk();

        $this->assertSame(2, $response->json('per_page'));
        $this->assertSame(5, $response->json('total'));
        $this->assertSame(3, $response->json('last_page'));
        $this->assertCount(2, $response->json('data'));
        $this->assertSame($transactions[4]->id, $response->json('data.0.id'));
    }

    public function test_guest_cannot_access_user_history_or_detail(): void
    {
        $transaction = $this->createTransaction(User::factory()->create(), User::factory()->create());

        $this->getJson('/transaksi-cod/riwayat')->assertUnauthorized();
        $this->getJson("/transaksi-cod/riwayat/{$transaction->id}")->assertUnauthorized();
    }

    public function test_buyer_and_seller_can_open_their_transaction_detail(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $transaction = $this->createTransaction($buyer, $seller, [
            'status' => 'cancelled',
            'cancelled_by' => $buyer->id,
            'cancellation_reason' => 'Jadwal berubah.',
            'buyer_checked_in_at' => now()->subHours(2),
            'seller_checked_in_at' => now()->subHour(),
            'buyer_checked_out_at' => now()->subMinutes(40),
            'seller_checked_out_at' => now()->subMinutes(30),
        ]);

        $this->actingAs($buyer)->getJson("/transaksi-cod/riwayat/{$transaction->id}")
            ->assertOk()
            ->assertJsonPath('data.viewer_role', 'buyer')
            ->assertJsonPath('data.buyer.id', $buyer->id)
            ->assertJsonPath('data.seller.id', $seller->id)
            ->assertJsonPath('data.cancellation_reason', 'Jadwal berubah.')
            ->assertJsonPath('data.cancelled_by.id', $buyer->id)
            ->assertJsonPath('data.buyer_checked_in_at', $transaction->buyer_checked_in_at->utc()->toIso8601String())
            ->assertJsonPath('data.seller_checked_out_at', $transaction->seller_checked_out_at->utc()->toIso8601String());

        $this->actingAs($seller)->getJson("/transaksi-cod/riwayat/{$transaction->id}")
            ->assertOk()
            ->assertJsonPath('data.viewer_role', 'seller');
    }

    public function test_completed_transaction_history_returns_stored_completed_at(): void
    {
        $completedAt = CarbonImmutable::parse('2027-01-01T04:15:00+00:00');
        $buyer = User::factory()->create();
        $transaction = $this->createTransaction($buyer, User::factory()->create(), [
            'status' => 'completed',
            'completed_at' => $completedAt,
        ]);

        $this->actingAs($buyer)
            ->getJson("/transaksi-cod/riwayat/{$transaction->id}")
            ->assertOk()
            ->assertJsonPath('data.completed_at', $completedAt->toIso8601String());
    }

    public function test_detail_uses_agreed_price_and_excludes_sensitive_user_data(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $transaction = $this->createTransaction($buyer, $seller, ['agreed_price' => '54321.00']);
        $transaction->product->forceFill(['price' => 99999])->save();

        $response = $this->actingAs($buyer)
            ->getJson("/transaksi-cod/riwayat/{$transaction->id}")
            ->assertOk()
            ->assertJsonPath('data.agreed_price', '54321.00')
            ->assertJsonMissingPath('data.buyer.email')
            ->assertJsonMissingPath('data.buyer.phone')
            ->assertJsonMissingPath('data.buyer.password')
            ->assertJsonMissingPath('data.seller.email');

        $this->assertSame('pending', $transaction->fresh()->status);
        $this->assertSame('available', $transaction->product->fresh()->availability_status);
    }

    public function test_history_still_returns_transaction_when_product_is_soft_deleted(): void
    {
        $buyer = User::factory()->create();
        $transaction = $this->createTransaction($buyer, User::factory()->create());
        $transaction->product->delete();

        $this->actingAs($buyer)->getJson("/transaksi-cod/riwayat/{$transaction->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $transaction->id)
            ->assertJsonPath('data.product_id', $transaction->product_id)
            ->assertJsonPath('data.product', null);
    }

    public function test_admin_can_view_all_transactions_and_open_any_detail(): void
    {
        $first = $this->createTransaction(User::factory()->create(), User::factory()->create());
        $second = $this->createTransaction(User::factory()->create(), User::factory()->create(), [
            'status' => 'completed',
        ]);
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->getJson('/admin/transaksi-cod/riwayat')
            ->assertOk()
            ->assertJsonPath('total', 2);

        $this->actingAs($admin)->getJson("/admin/transaksi-cod/riwayat/{$first->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $first->id)
            ->assertJsonPath('data.viewer_role', 'admin');
        $this->assertSame('completed', $second->fresh()->status);
    }

    public function test_regular_user_cannot_access_admin_history_endpoints(): void
    {
        $transaction = $this->createTransaction(User::factory()->create(), User::factory()->create());
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/admin/transaksi-cod/riwayat')->assertForbidden();
        $this->actingAs($user)->getJson("/admin/transaksi-cod/riwayat/{$transaction->id}")->assertForbidden();
    }

    public function test_developer_role_does_not_automatically_get_admin_history_access(): void
    {
        $developer = $this->userWithRole('developer');

        $this->actingAs($developer)->getJson('/admin/transaksi-cod/riwayat')->assertForbidden();
    }

    public function test_guest_cannot_access_admin_history_endpoints(): void
    {
        $this->getJson('/admin/transaksi-cod/riwayat')->assertUnauthorized();
        $this->getJson('/admin/transaksi-cod/riwayat/1')->assertUnauthorized();
    }

    public function test_admin_history_supports_status_filter_and_pagination(): void
    {
        $this->createTransaction(User::factory()->create(), User::factory()->create(), ['status' => 'completed']);
        $this->createTransaction(User::factory()->create(), User::factory()->create(), ['status' => 'completed']);
        $this->createTransaction(User::factory()->create(), User::factory()->create(), ['status' => 'pending']);
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->getJson('/admin/transaksi-cod/riwayat?status=completed&per_page=1')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('per_page', 1)
            ->assertJsonPath('last_page', 2)
            ->assertJsonPath('data.0.status', 'completed');
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    private function freezeHistoryTime(): CarbonImmutable
    {
        $now = CarbonImmutable::parse('2027-02-01T12:00:00+00:00');
        $this->travelTo($now);

        return $now;
    }

    private function createTransaction(User $buyer, User $seller, array $overrides = []): Transaction
    {
        $suffix = Str::lower(Str::random(8));
        $category = Category::query()->create([
            'name' => 'Kategori Riwayat '.$suffix,
            'slug' => 'kategori-riwayat-'.$suffix,
            'is_active' => true,
        ]);
        $product = $seller->products()->make([
            'category_id' => $category->id,
            'name' => 'Produk Riwayat '.$suffix,
            'slug' => 'produk-riwayat-'.$suffix,
            'description' => 'Produk uji riwayat transaksi.',
            'price' => 100000,
            'condition' => 'bekas_baik',
        ]);
        $product->forceFill([
            'moderation_status' => 'approved',
            'availability_status' => 'available',
        ])->save();

        $location = CampusLocation::query()->create([
            'name' => 'Safe Zone Riwayat '.$suffix,
            'description' => 'Lokasi uji riwayat.',
            'is_active' => true,
        ]);
        $transaction = new Transaction([
            'product_id' => $product->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => now()->addDay(),
        ]);
        $transaction->forceFill(array_merge([
            'transaction_code' => 'COD-'.Str::upper(substr(str_replace('-', '', (string) Str::uuid()), 0, 26)),
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'agreed_price' => '100000.00',
            'status' => 'pending',
            'expires_at' => now()->addHours(24),
        ], $overrides))->save();

        return $transaction;
    }
}
