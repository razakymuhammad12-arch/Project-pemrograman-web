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
use Illuminate\Database\QueryException;
use RuntimeException;
use Tests\TestCase;

class TransactionCodTest extends TestCase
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

    public function test_buyer_can_submit_cod_and_server_sets_transaction_data(): void
    {
        $this->travelTo(now()->startOfMinute());
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $product = $this->createProduct($seller, ['price' => 87500]);
        $location = $this->createLocation();

        $response = $this->actingAs($buyer)->postJson('/transaksi-cod', [
            'product_id' => $product->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => $this->futureLocalSchedule(),
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.product_id', $product->id)
            ->assertJsonPath('data.campus_location_id', $location->id)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.agreed_price', '87500.00')
            ->assertJsonPath('data.scheduled_at', now('UTC')->addDay()->toIso8601String())
            ->assertJsonPath('data.expires_at', now('UTC')->addHours(24)->toIso8601String());

        $transaction = Transaction::query()->firstOrFail();
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'product_id' => $product->id,
            'campus_location_id' => $location->id,
            'agreed_price' => '87500.00',
            'status' => 'pending',
            'expires_at' => now()->addHours(24)->toDateTimeString(),
        ]);
        $this->assertSame('available', $product->fresh()->availability_status);
        $this->assertStringStartsWith('COD-', $transaction->transaction_code);
        $this->assertLessThanOrEqual(30, strlen($transaction->transaction_code));
    }

    public function test_datetime_local_schedule_is_interpreted_as_jakarta_time_and_returned_in_utc(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-01T03:00:00+00:00'));
        $buyer = User::factory()->create();
        $product = $this->createProduct(User::factory()->create());
        $location = $this->createLocation();

        $response = $this->actingAs($buyer)->postJson('/transaksi-cod', [
            'product_id' => $product->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => '2027-01-01T10:15',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.scheduled_at', '2027-01-01T03:15:00+00:00');
        $this->assertDatabaseHas('transactions', [
            'product_id' => $product->id,
            'scheduled_at' => '2027-01-01 03:15:00',
        ]);
    }

    public function test_datetime_local_with_seconds_is_supported(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-01T03:00:00+00:00'));
        $product = $this->createProduct(User::factory()->create());
        $location = $this->createLocation();

        $this->actingAs(User::factory()->create())->postJson('/transaksi-cod', [
            'product_id' => $product->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => '2027-01-01T10:15:30',
        ])->assertCreated()
            ->assertJsonPath('data.scheduled_at', '2027-01-01T03:15:30+00:00');
    }

    public function test_past_datetime_local_schedule_is_rejected(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-01T03:00:00+00:00'));
        $product = $this->createProduct(User::factory()->create());
        $location = $this->createLocation();

        $this->actingAs(User::factory()->create())->postJson('/transaksi-cod', [
            'product_id' => $product->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => '2027-01-01T09:59',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('scheduled_at');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_datetime_local_schedule_equal_to_now_is_rejected(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-01T03:00:00+00:00'));
        $product = $this->createProduct(User::factory()->create());
        $location = $this->createLocation();

        $this->actingAs(User::factory()->create())->postJson('/transaksi-cod', [
            'product_id' => $product->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => '2027-01-01T10:00',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('scheduled_at');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_generated_transaction_codes_are_unique(): void
    {
        $buyer = User::factory()->create();
        $location = $this->createLocation();
        $firstProduct = $this->createProduct(User::factory()->create());
        $secondProduct = $this->createProduct(User::factory()->create());

        $first = $this->actingAs($buyer)->postJson('/transaksi-cod', [
            'product_id' => $firstProduct->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => $this->futureLocalSchedule(),
        ])->assertCreated()->json('data.transaction_code');

        $second = $this->actingAs($buyer)->postJson('/transaksi-cod', [
            'product_id' => $secondProduct->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => $this->futureLocalSchedule(),
        ])->assertCreated()->json('data.transaction_code');

        $this->assertNotSame($first, $second);
        $this->assertSame(2, Transaction::query()->distinct('transaction_code')->count('transaction_code'));
    }

    public function test_unique_transaction_code_collision_retries_with_a_new_code(): void
    {
        $buyer = User::factory()->create();
        $location = $this->createLocation();
        $existingProduct = $this->createProduct(User::factory()->create());
        $newProduct = $this->createProduct(User::factory()->create());
        $existing = $this->createTransaction($existingProduct, $buyer, $location);
        $attempts = 0;

        Event::listen('eloquent.creating: '.Transaction::class, function (Transaction $transaction) use (&$attempts, $existing): void {
            $attempts++;

            if ($attempts === 1) {
                $transaction->transaction_code = $existing->transaction_code;
            }
        });

        $response = $this->actingAs($buyer)->postJson('/transaksi-cod', [
            'product_id' => $newProduct->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => $this->futureLocalSchedule(),
        ]);

        $response->assertCreated();
        $this->assertSame(2, $attempts);
        $this->assertNotSame($existing->transaction_code, $response->json('data.transaction_code'));
        $this->assertDatabaseCount('transactions', 2);
    }

    public function test_non_code_database_error_is_not_retried(): void
    {
        $buyer = User::factory()->create();
        $product = $this->createProduct(User::factory()->create());
        $location = $this->createLocation();
        $attempts = 0;

        Event::listen('eloquent.creating: '.Transaction::class, function (Transaction $transaction) use (&$attempts): void {
            $attempts++;
            $transaction->product_id = 999999;
        });

        $this->actingAs($buyer)->postJson('/transaksi-cod', [
            'product_id' => $product->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => $this->futureLocalSchedule(),
        ])->assertServerError();

        $this->assertSame(1, $attempts);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_guest_cannot_submit_cod(): void
    {
        $product = $this->createProduct(User::factory()->create());
        $location = $this->createLocation();

        $this->postJson('/transaksi-cod', [
            'product_id' => $product->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => $this->futureLocalSchedule(),
        ])->assertUnauthorized();

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_product_owner_cannot_request_cod_for_own_product(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($owner);
        $location = $this->createLocation();

        $this->actingAs($owner)->postJson('/transaksi-cod', [
            'product_id' => $product->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => $this->futureLocalSchedule(),
        ])->assertForbidden();

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_product_must_be_approved_and_available(): void
    {
        $buyer = User::factory()->create();
        $location = $this->createLocation();

        foreach ([
            ['moderation_status' => 'pending'],
            ['availability_status' => 'reserved'],
        ] as $overrides) {
            $product = $this->createProduct(User::factory()->create(), $overrides);

            $this->actingAs($buyer)->postJson('/transaksi-cod', [
                'product_id' => $product->id,
                'campus_location_id' => $location->id,
                'scheduled_at' => $this->futureLocalSchedule(),
            ])->assertConflict();
        }

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_inactive_or_unknown_safe_zone_is_rejected(): void
    {
        $buyer = User::factory()->create();
        $product = $this->createProduct(User::factory()->create());
        $inactiveLocation = $this->createLocation(false);

        $payload = [
            'product_id' => $product->id,
            'campus_location_id' => $inactiveLocation->id,
            'scheduled_at' => $this->futureLocalSchedule(),
        ];

        $this->actingAs($buyer)->postJson('/transaksi-cod', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('campus_location_id');

        $payload['campus_location_id'] = 999999;
        $this->actingAs($buyer)->postJson('/transaksi-cod', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('campus_location_id');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_safe_zone_endpoint_returns_only_active_database_locations(): void
    {
        $active = $this->createLocation(true, 'Safe Zone aktif');
        $this->createLocation(false, 'Safe Zone nonaktif');

        $this->getJson('/safe-zones')
            ->assertOk()
            ->assertJsonPath('data.0.id', $active->id)
            ->assertJsonPath('data.0.name', $active->name)
            ->assertJsonCount(1, 'data');
    }

    public function test_untrusted_transaction_fields_are_rejected_and_not_saved(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $product = $this->createProduct($seller, ['price' => 87500]);
        $location = $this->createLocation();

        $this->actingAs($buyer)->postJson('/transaksi-cod', [
            'product_id' => $product->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => $this->futureLocalSchedule(),
            'buyer_id' => $seller->id,
            'seller_id' => $buyer->id,
            'agreed_price' => 1,
            'status' => 'accepted',
            'expires_at' => now()->addYears(5)->toDateTimeString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('request');

        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame('available', $product->fresh()->availability_status);
    }

    public function test_second_request_is_rejected_while_an_active_transaction_exists(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $product = $this->createProduct($seller);
        $location = $this->createLocation();
        $this->createTransaction($product, $buyer, $location, [
            'status' => 'pending',
            'expires_at' => now()->addHour(),
        ]);

        $this->actingAs(User::factory()->create())->postJson('/transaksi-cod', [
            'product_id' => $product->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => $this->futureLocalSchedule(),
        ])->assertConflict();

        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_expired_pending_request_does_not_block_new_request_or_change_old_status(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $product = $this->createProduct($seller);
        $location = $this->createLocation();
        $oldTransaction = $this->createTransaction($product, $buyer, $location, [
            'status' => 'pending',
            'expires_at' => now()->subMinute(),
        ]);

        $response = $this->actingAs(User::factory()->create())->postJson('/transaksi-cod', [
            'product_id' => $product->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => $this->futureLocalSchedule(),
        ]);

        $response->assertCreated();
        $this->assertDatabaseCount('transactions', 2);
        $this->assertSame('pending', $oldTransaction->fresh()->status);
    }

    public function test_expired_accepted_request_does_not_block_if_both_parties_have_not_checked_in(): void
    {
        $seller = User::factory()->create();
        $product = $this->createProduct($seller);
        $location = $this->createLocation();
        $oldTransaction = $this->createTransaction($product, User::factory()->create(), $location, [
            'status' => 'accepted',
            'expires_at' => now()->subMinute(),
        ]);

        $this->actingAs(User::factory()->create())->postJson('/transaksi-cod', [
            'product_id' => $product->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => $this->futureLocalSchedule(),
        ])->assertCreated();

        $this->assertSame('accepted', $oldTransaction->fresh()->status);
    }

    public function test_expired_check_in_deadline_still_blocks_if_both_parties_checked_in(): void
    {
        $seller = User::factory()->create();
        $product = $this->createProduct($seller);
        $location = $this->createLocation();
        $oldTransaction = $this->createTransaction($product, User::factory()->create(), $location, [
            'status' => 'check_in',
            'expires_at' => now()->subMinute(),
            'buyer_checked_in_at' => now()->subHours(2),
            'seller_checked_in_at' => now()->subHours(1),
        ]);

        $this->actingAs(User::factory()->create())->postJson('/transaksi-cod', [
            'product_id' => $product->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => $this->futureLocalSchedule(),
        ])->assertConflict();

        $this->assertSame('check_in', $oldTransaction->fresh()->status);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_expired_check_in_deadline_does_not_block_if_only_one_party_checked_in(): void
    {
        $seller = User::factory()->create();
        $product = $this->createProduct($seller);
        $location = $this->createLocation();
        $oldTransaction = $this->createTransaction($product, User::factory()->create(), $location, [
            'status' => 'check_in',
            'expires_at' => now()->subMinute(),
            'buyer_checked_in_at' => now()->subHours(2),
        ]);

        $this->actingAs(User::factory()->create())->postJson('/transaksi-cod', [
            'product_id' => $product->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => $this->futureLocalSchedule(),
        ])->assertCreated();

        $this->assertSame('check_in', $oldTransaction->fresh()->status);
        $this->assertDatabaseCount('transactions', 2);
    }

    public function test_failed_insert_rolls_back_without_partial_transaction(): void
    {
        $buyer = User::factory()->create();
        $product = $this->createProduct(User::factory()->create());
        $location = $this->createLocation();

        Event::listen('eloquent.created: '.Transaction::class, function (): void {
            throw new RuntimeException('Simulated transaction insert failure.');
        });

        $this->actingAs($buyer)->postJson('/transaksi-cod', [
            'product_id' => $product->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => $this->futureLocalSchedule(),
        ])->assertServerError();

        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame('available', $product->fresh()->availability_status);
    }

    public function test_seller_can_accept_pending_cod_and_product_becomes_reserved(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-01T03:00:00+00:00'));
        $seller = User::factory()->create();
        $product = $this->createProduct($seller);
        $transaction = $this->createTransaction($product, User::factory()->create(), $this->createLocation());

        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/accept")
            ->assertOk()
            ->assertJsonPath('data.status', 'accepted')
            ->assertJsonPath('data.product.availability_status', 'reserved');

        $transaction->refresh();
        $this->assertSame('accepted', $transaction->status);
        $this->assertSame(
            CarbonImmutable::instance($transaction->scheduled_at)->utc()->addHours(12)->toIso8601String(),
            $transaction->expires_at->utc()->toIso8601String(),
        );
        $this->assertSame('reserved', $product->fresh()->availability_status);
    }

    public function test_seller_can_reject_pending_cod_and_product_remains_available(): void
    {
        $seller = User::factory()->create();
        $product = $this->createProduct($seller);
        $transaction = $this->createTransaction($product, User::factory()->create(), $this->createLocation());
        $scheduledAt = $transaction->scheduled_at->toISOString();
        $expiresAt = $transaction->expires_at->toISOString();

        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/reject")
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.product.availability_status', 'available');

        $transaction->refresh();
        $this->assertSame('rejected', $transaction->status);
        $this->assertSame($scheduledAt, $transaction->scheduled_at->toISOString());
        $this->assertSame($expiresAt, $transaction->expires_at->toISOString());
        $this->assertNull($transaction->cancellation_reason);
        $this->assertSame('available', $product->fresh()->availability_status);
    }

    public function test_guest_cannot_accept_or_reject_cod(): void
    {
        [$product, $transaction] = $this->pendingTransaction();

        $this->postJson("/transaksi-cod/{$transaction->id}/accept")->assertUnauthorized();
        $this->postJson("/transaksi-cod/{$transaction->id}/reject")->assertUnauthorized();

        $this->assertSame('pending', $transaction->fresh()->status);
        $this->assertSame('available', $product->fresh()->availability_status);
    }

    public function test_buyer_cannot_accept_or_reject_own_cod_request(): void
    {
        [$product, $transaction, $buyer] = $this->pendingTransaction();

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/accept")->assertForbidden();
        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/reject")->assertForbidden();

        $this->assertSame('pending', $transaction->fresh()->status);
        $this->assertSame('available', $product->fresh()->availability_status);
    }

    public function test_other_user_cannot_accept_or_reject_cod(): void
    {
        [$product, $transaction] = $this->pendingTransaction();
        $otherUser = User::factory()->create();

        $this->actingAs($otherUser)->postJson("/transaksi-cod/{$transaction->id}/accept")->assertForbidden();
        $this->actingAs($otherUser)->postJson("/transaksi-cod/{$transaction->id}/reject")->assertForbidden();

        $this->assertSame('pending', $transaction->fresh()->status);
        $this->assertSame('available', $product->fresh()->availability_status);
    }

    public function test_non_pending_transaction_cannot_be_processed_again(): void
    {
        foreach (['accepted', 'rejected'] as $status) {
            $seller = User::factory()->create();
            $product = $this->createProduct($seller, [
                'availability_status' => $status === 'accepted' ? 'reserved' : 'available',
            ]);
            $transaction = $this->createTransaction($product, User::factory()->create(), $this->createLocation(), [
                'status' => $status,
            ]);

            $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/accept")->assertConflict();
            $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/reject")->assertConflict();
            $this->assertSame($status, $transaction->fresh()->status);
            $this->assertSame($status === 'accepted' ? 'reserved' : 'available', $product->fresh()->availability_status);
        }
    }

    public function test_expired_pending_transaction_cannot_be_processed(): void
    {
        $seller = User::factory()->create();
        $product = $this->createProduct($seller);
        $transaction = $this->createTransaction($product, User::factory()->create(), $this->createLocation(), [
            'expires_at' => now()->subSecond(),
        ]);

        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/accept")->assertConflict();
        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/reject")->assertConflict();

        $this->assertSame('pending', $transaction->fresh()->status);
        $this->assertSame('available', $product->fresh()->availability_status);
    }

    public function test_transaction_with_past_schedule_cannot_be_accepted(): void
    {
        $seller = User::factory()->create();
        $product = $this->createProduct($seller);
        $transaction = $this->createTransaction($product, User::factory()->create(), $this->createLocation(), [
            'scheduled_at' => CarbonImmutable::now('UTC')->subMinute(),
        ]);

        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/accept")->assertConflict();

        $this->assertSame('pending', $transaction->fresh()->status);
        $this->assertSame('available', $product->fresh()->availability_status);
    }

    public function test_action_rejects_untrusted_fields_without_changing_transaction_or_product(): void
    {
        [$product, $transaction, , $seller] = $this->pendingTransaction();
        $originalExpiry = $transaction->expires_at->toISOString();

        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/accept", [
            'seller_id' => User::factory()->create()->id,
            'status' => 'accepted',
            'agreed_price' => 1,
            'expires_at' => now()->addYears(2)->toISOString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('request');

        $transaction->refresh();
        $this->assertSame('pending', $transaction->status);
        $this->assertSame($originalExpiry, $transaction->expires_at->toISOString());
        $this->assertSame('available', $product->fresh()->availability_status);
    }

    public function test_accept_failure_rolls_back_transaction_and_product_changes(): void
    {
        $seller = User::factory()->create();
        $product = $this->createProduct($seller);
        $transaction = $this->createTransaction($product, User::factory()->create(), $this->createLocation());
        $originalExpiry = $transaction->expires_at->toISOString();

        Event::listen('eloquent.updating: '.Product::class, function (): void {
            throw new RuntimeException('Simulated product update failure.');
        });

        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/accept")->assertServerError();

        $transaction->refresh();
        $this->assertSame('pending', $transaction->status);
        $this->assertSame($originalExpiry, $transaction->expires_at->toISOString());
        $this->assertSame('available', $product->fresh()->availability_status);
    }

    public function test_buyer_can_cancel_pending_transaction(): void
    {
        [$product, $transaction, $buyer] = $this->pendingTransaction();

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/cancel", [
            'cancellation_reason' => 'Rencana pembeli berubah.',
        ])->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.product.availability_status', 'available')
            ->assertJsonMissingPath('data.buyer')
            ->assertJsonMissingPath('data.seller');

        $transaction->refresh();
        $this->assertSame('cancelled', $transaction->status);
        $this->assertSame($buyer->id, $transaction->cancelled_by);
        $this->assertSame('Rencana pembeli berubah.', $transaction->cancellation_reason);
        $this->assertSame('available', $product->fresh()->availability_status);
    }

    public function test_seller_can_cancel_pending_transaction(): void
    {
        [$product, $transaction, , $seller] = $this->pendingTransaction();

        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/cancel", [
            'cancellation_reason' => 'Barang tidak lagi dapat diserahkan.',
        ])->assertOk()->assertJsonPath('data.status', 'cancelled');

        $this->assertSame($seller->id, $transaction->fresh()->cancelled_by);
        $this->assertSame('available', $product->fresh()->availability_status);
    }

    public function test_buyer_can_cancel_accepted_transaction_and_product_returns_to_available(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $product = $this->createProduct($seller, ['availability_status' => 'reserved']);
        $transaction = $this->createTransaction($product, $buyer, $this->createLocation(), [
            'status' => 'accepted',
        ]);
        $scheduledAt = $transaction->scheduled_at->toISOString();
        $expiresAt = $transaction->expires_at->toISOString();

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/cancel", [
            'cancellation_reason' => 'Pembeli tidak dapat hadir.',
        ])->assertOk()->assertJsonPath('data.product.availability_status', 'available');

        $transaction->refresh();
        $this->assertSame('cancelled', $transaction->status);
        $this->assertSame($buyer->id, $transaction->cancelled_by);
        $this->assertSame($scheduledAt, $transaction->scheduled_at->toISOString());
        $this->assertSame($expiresAt, $transaction->expires_at->toISOString());
        $this->assertSame('available', $product->fresh()->availability_status);
    }

    public function test_seller_can_cancel_accepted_transaction(): void
    {
        $seller = User::factory()->create();
        $product = $this->createProduct($seller, ['availability_status' => 'reserved']);
        $transaction = $this->createTransaction($product, User::factory()->create(), $this->createLocation(), [
            'status' => 'accepted',
        ]);

        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/cancel", [
            'cancellation_reason' => 'Penjual membatalkan janji.',
        ])->assertOk();

        $this->assertSame($seller->id, $transaction->fresh()->cancelled_by);
        $this->assertSame('available', $product->fresh()->availability_status);
    }

    public function test_empty_or_whitespace_cancellation_reason_is_rejected(): void
    {
        [$product, $transaction, $buyer] = $this->pendingTransaction();

        foreach (['', '     ', "\t\n"] as $reason) {
            $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/cancel", [
                'cancellation_reason' => $reason,
            ])->assertUnprocessable()->assertJsonValidationErrors('cancellation_reason');
        }

        $this->assertSame('pending', $transaction->fresh()->status);
        $this->assertNull($transaction->fresh()->cancellation_reason);
        $this->assertSame('available', $product->fresh()->availability_status);
    }

    public function test_cancellation_reason_longer_than_text_safe_limit_is_rejected(): void
    {
        [$product, $transaction, $buyer] = $this->pendingTransaction();

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/cancel", [
            'cancellation_reason' => str_repeat('a', 16001),
        ])->assertUnprocessable()->assertJsonValidationErrors('cancellation_reason');

        $this->assertSame('pending', $transaction->fresh()->status);
        $this->assertNull($transaction->fresh()->cancellation_reason);
        $this->assertSame('available', $product->fresh()->availability_status);
    }

    public function test_guest_cannot_cancel_transaction(): void
    {
        [$product, $transaction] = $this->pendingTransaction();

        $this->postJson("/transaksi-cod/{$transaction->id}/cancel", [
            'cancellation_reason' => 'Alasan uji.',
        ])->assertUnauthorized();

        $this->assertSame('pending', $transaction->fresh()->status);
        $this->assertNull($transaction->fresh()->cancelled_by);
        $this->assertSame('available', $product->fresh()->availability_status);
    }

    public function test_unrelated_user_cannot_cancel_transaction(): void
    {
        [$product, $transaction] = $this->pendingTransaction();

        $this->actingAs(User::factory()->create())->postJson("/transaksi-cod/{$transaction->id}/cancel", [
            'cancellation_reason' => 'Alasan uji.',
        ])->assertForbidden();

        $this->assertSame('pending', $transaction->fresh()->status);
        $this->assertNull($transaction->fresh()->cancelled_by);
        $this->assertSame('available', $product->fresh()->availability_status);
    }

    public function test_non_cancellable_transaction_statuses_are_rejected(): void
    {
        foreach (['check_in', 'completed', 'rejected', 'cancelled', 'expired'] as $status) {
            $seller = User::factory()->create();
            $buyer = User::factory()->create();
            $product = $this->createProduct($seller);
            $transaction = $this->createTransaction($product, $buyer, $this->createLocation(), [
                'status' => $status,
            ]);

            $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/cancel", [
                'cancellation_reason' => 'Alasan uji.',
            ])->assertConflict();

            $this->assertSame($status, $transaction->fresh()->status);
            $this->assertNull($transaction->fresh()->cancelled_by);
            $this->assertSame('available', $product->fresh()->availability_status);
        }
    }

    public function test_extra_cancellation_fields_are_rejected_without_changes(): void
    {
        [$product, $transaction, $buyer] = $this->pendingTransaction();

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/cancel", [
            'cancellation_reason' => 'Alasan uji.',
            'cancelled_by' => User::factory()->create()->id,
            'status' => 'cancelled',
        ])->assertUnprocessable()->assertJsonValidationErrors('request');

        $this->assertSame('pending', $transaction->fresh()->status);
        $this->assertNull($transaction->fresh()->cancelled_by);
        $this->assertNull($transaction->fresh()->cancellation_reason);
        $this->assertSame('available', $product->fresh()->availability_status);
    }

    public function test_product_stays_reserved_when_another_active_transaction_exists(): void
    {
        $seller = User::factory()->create();
        $product = $this->createProduct($seller, ['availability_status' => 'reserved']);
        $first = $this->createTransaction($product, User::factory()->create(), $this->createLocation(), [
            'status' => 'accepted',
        ]);
        $otherActive = $this->createTransaction($product, User::factory()->create(), $this->createLocation(), [
            'status' => 'pending',
            'expires_at' => now()->addHour(),
        ]);

        $this->actingAs($first->buyer)->postJson("/transaksi-cod/{$first->id}/cancel", [
            'cancellation_reason' => 'Batalkan transaksi pertama.',
        ])->assertOk();

        $this->assertSame('cancelled', $first->fresh()->status);
        $this->assertSame('pending', $otherActive->fresh()->status);
        $this->assertSame('reserved', $product->fresh()->availability_status);
    }

    public function test_product_update_failure_rolls_back_cancellation(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $product = $this->createProduct($seller, ['availability_status' => 'reserved']);
        $transaction = $this->createTransaction($product, $buyer, $this->createLocation(), [
            'status' => 'accepted',
        ]);

        Event::listen('eloquent.updating: '.Product::class, function (): void {
            throw new RuntimeException('Simulated product update failure.');
        });

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/cancel", [
            'cancellation_reason' => 'Alasan uji rollback.',
        ])->assertServerError();

        $transaction->refresh();
        $this->assertSame('accepted', $transaction->status);
        $this->assertNull($transaction->cancelled_by);
        $this->assertNull($transaction->cancellation_reason);
        $this->assertSame('reserved', $product->fresh()->availability_status);
    }

    public function test_buyer_can_check_in_and_server_records_buyer_timestamp(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-01T03:00:00+00:00'));
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $product = $this->createProduct($seller);
        $transaction = $this->createTransaction($product, $buyer, $this->createLocation(), [
            'status' => 'accepted',
            'expires_at' => now('UTC')->addHour(),
        ]);

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-in")
            ->assertOk()
            ->assertJsonPath('data.status', 'check_in')
            ->assertJsonPath('data.buyer_checked_in_at', now('UTC')->toIso8601String())
            ->assertJsonPath('data.seller_checked_in_at', null);

        $this->assertSame('check_in', $transaction->fresh()->status);
        $this->assertNotNull($transaction->fresh()->buyer_checked_in_at);
        $this->assertNull($transaction->fresh()->seller_checked_in_at);
    }

    public function test_seller_can_check_in_and_server_records_seller_timestamp(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-01T03:00:00+00:00'));
        $seller = User::factory()->create();
        $product = $this->createProduct($seller);
        $transaction = $this->createTransaction($product, User::factory()->create(), $this->createLocation(), [
            'status' => 'accepted',
            'expires_at' => now('UTC')->addHour(),
        ]);

        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/check-in")
            ->assertOk()
            ->assertJsonPath('data.status', 'check_in')
            ->assertJsonPath('data.buyer_checked_in_at', null)
            ->assertJsonPath('data.seller_checked_in_at', now('UTC')->toIso8601String());

        $this->assertSame('check_in', $transaction->fresh()->status);
        $this->assertNotNull($transaction->fresh()->seller_checked_in_at);
        $this->assertNull($transaction->fresh()->buyer_checked_in_at);
    }

    public function test_second_party_check_in_keeps_status_check_in_not_completed(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-01T03:00:00+00:00'));
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $product = $this->createProduct($seller);
        $transaction = $this->createTransaction($product, $buyer, $this->createLocation(), [
            'status' => 'accepted',
            'expires_at' => now('UTC')->addHour(),
        ]);

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-in")->assertOk();
        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/check-in")
            ->assertOk()
            ->assertJsonPath('data.status', 'check_in')
            ->assertJsonPath('data.buyer_checked_in_at', now('UTC')->toIso8601String())
            ->assertJsonPath('data.seller_checked_in_at', now('UTC')->toIso8601String());

        $transaction->refresh();
        $this->assertSame('check_in', $transaction->status);
        $this->assertNotNull($transaction->buyer_checked_in_at);
        $this->assertNotNull($transaction->seller_checked_in_at);
        $this->assertNotSame('completed', $transaction->status);
    }

    public function test_buyer_cannot_submit_seller_check_in_timestamp(): void
    {
        $buyer = User::factory()->create();
        $product = $this->createProduct(User::factory()->create());
        $transaction = $this->createTransaction($product, $buyer, $this->createLocation(), ['status' => 'accepted']);

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-in", [
            'seller_checked_in_at' => now()->toIso8601String(),
        ])->assertUnprocessable()->assertJsonValidationErrors('request');

        $this->assertSame('accepted', $transaction->fresh()->status);
        $this->assertNull($transaction->fresh()->buyer_checked_in_at);
        $this->assertNull($transaction->fresh()->seller_checked_in_at);
    }

    public function test_seller_cannot_submit_buyer_check_in_timestamp(): void
    {
        $seller = User::factory()->create();
        $product = $this->createProduct($seller);
        $transaction = $this->createTransaction($product, User::factory()->create(), $this->createLocation(), ['status' => 'accepted']);

        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/check-in", [
            'buyer_checked_in_at' => now()->toIso8601String(),
        ])->assertUnprocessable()->assertJsonValidationErrors('request');

        $this->assertSame('accepted', $transaction->fresh()->status);
        $this->assertNull($transaction->fresh()->buyer_checked_in_at);
        $this->assertNull($transaction->fresh()->seller_checked_in_at);
    }

    public function test_same_party_cannot_check_in_twice(): void
    {
        $buyer = User::factory()->create();
        $product = $this->createProduct(User::factory()->create());
        $transaction = $this->createTransaction($product, $buyer, $this->createLocation(), ['status' => 'accepted']);

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-in")->assertOk();
        $originalTimestamp = $transaction->fresh()->buyer_checked_in_at->toISOString();

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-in")->assertConflict();

        $this->assertSame('check_in', $transaction->fresh()->status);
        $this->assertSame($originalTimestamp, $transaction->fresh()->buyer_checked_in_at->toISOString());
    }

    public function test_unrelated_user_cannot_check_in(): void
    {
        $product = $this->createProduct(User::factory()->create());
        $transaction = $this->createTransaction($product, User::factory()->create(), $this->createLocation(), ['status' => 'accepted']);

        $this->actingAs(User::factory()->create())->postJson("/transaksi-cod/{$transaction->id}/check-in")
            ->assertForbidden();

        $this->assertSame('accepted', $transaction->fresh()->status);
        $this->assertNull($transaction->fresh()->buyer_checked_in_at);
        $this->assertNull($transaction->fresh()->seller_checked_in_at);
    }

    public function test_guest_cannot_check_in(): void
    {
        $product = $this->createProduct(User::factory()->create());
        $transaction = $this->createTransaction($product, User::factory()->create(), $this->createLocation(), ['status' => 'accepted']);

        $this->postJson("/transaksi-cod/{$transaction->id}/check-in")->assertUnauthorized();

        $this->assertSame('accepted', $transaction->fresh()->status);
        $this->assertNull($transaction->fresh()->buyer_checked_in_at);
        $this->assertNull($transaction->fresh()->seller_checked_in_at);
    }

    public function test_pending_and_terminal_transactions_cannot_check_in(): void
    {
        foreach (['pending', 'rejected', 'cancelled', 'expired', 'completed'] as $status) {
            $buyer = User::factory()->create();
            $product = $this->createProduct(User::factory()->create());
            $transaction = $this->createTransaction($product, $buyer, $this->createLocation(), ['status' => $status]);

            $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-in")->assertConflict();

            $this->assertSame($status, $transaction->fresh()->status);
            $this->assertNull($transaction->fresh()->buyer_checked_in_at);
            $this->assertNull($transaction->fresh()->seller_checked_in_at);
        }
    }

    public function test_expired_transaction_cannot_check_in(): void
    {
        $buyer = User::factory()->create();
        $product = $this->createProduct(User::factory()->create());
        $transaction = $this->createTransaction($product, $buyer, $this->createLocation(), [
            'status' => 'accepted',
            'expires_at' => now()->subSecond(),
        ]);

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-in")->assertConflict();

        $this->assertSame('accepted', $transaction->fresh()->status);
        $this->assertNull($transaction->fresh()->buyer_checked_in_at);
    }

    public function test_second_party_cannot_check_in_after_expiry_when_only_one_party_checked_in(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-01T03:00:00+00:00'));
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $product = $this->createProduct($seller);
        $transaction = $this->createTransaction($product, $buyer, $this->createLocation(), [
            'status' => 'accepted',
            'expires_at' => now('UTC')->addMinute(),
        ]);

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-in")->assertOk();
        $buyerTimestamp = $transaction->fresh()->buyer_checked_in_at->toISOString();
        $this->travel(2)->minutes();

        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/check-in")->assertConflict();

        $transaction->refresh();
        $this->assertSame('check_in', $transaction->status);
        $this->assertSame($buyerTimestamp, $transaction->buyer_checked_in_at->toISOString());
        $this->assertNull($transaction->seller_checked_in_at);
    }

    public function test_both_check_ins_remain_valid_after_expiry_and_repeat_is_rejected(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-01T03:00:00+00:00'));
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $product = $this->createProduct($seller);
        $transaction = $this->createTransaction($product, $buyer, $this->createLocation(), [
            'status' => 'accepted',
            'expires_at' => now('UTC')->addMinute(),
        ]);

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-in")->assertOk();
        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/check-in")->assertOk();
        $buyerTimestamp = $transaction->fresh()->buyer_checked_in_at->toISOString();
        $sellerTimestamp = $transaction->fresh()->seller_checked_in_at->toISOString();
        $this->travel(2)->minutes();

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-in")
            ->assertConflict()
            ->assertJsonPath('message', 'Pihak ini sudah melakukan check-in.');

        $transaction->refresh();
        $this->assertSame('check_in', $transaction->status);
        $this->assertSame($buyerTimestamp, $transaction->buyer_checked_in_at->toISOString());
        $this->assertSame($sellerTimestamp, $transaction->seller_checked_in_at->toISOString());
    }

    public function test_check_in_write_failure_rolls_back_status_and_timestamp(): void
    {
        $buyer = User::factory()->create();
        $product = $this->createProduct(User::factory()->create());
        $transaction = $this->createTransaction($product, $buyer, $this->createLocation(), ['status' => 'accepted']);

        Event::listen('eloquent.updated: '.Transaction::class, function (): void {
            throw new RuntimeException('Simulated check-in persistence failure.');
        });

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-in")->assertServerError();

        $transaction->refresh();
        $this->assertSame('accepted', $transaction->status);
        $this->assertNull($transaction->buyer_checked_in_at);
        $this->assertNull($transaction->seller_checked_in_at);
    }

    public function test_buyer_can_check_out_after_both_parties_checked_in(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-01T03:00:00+00:00'));
        [$product, $transaction, $buyer] = $this->checkedInTransaction();

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-out")
            ->assertOk()
            ->assertJsonPath('data.status', 'check_in')
            ->assertJsonPath('data.buyer_checked_out_at', now('UTC')->toIso8601String())
            ->assertJsonPath('data.seller_checked_out_at', null)
            ->assertJsonPath('data.product.availability_status', 'reserved');

        $transaction->refresh();
        $this->assertSame('check_in', $transaction->status);
        $this->assertNotNull($transaction->buyer_checked_out_at);
        $this->assertNull($transaction->seller_checked_out_at);
        $this->assertNull($transaction->completed_at);
        $this->assertSame('reserved', $product->fresh()->availability_status);
    }

    public function test_seller_can_check_out_after_both_parties_checked_in(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-01T03:00:00+00:00'));
        [$product, $transaction, , $seller] = $this->checkedInTransaction();

        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/check-out")
            ->assertOk()
            ->assertJsonPath('data.status', 'check_in')
            ->assertJsonPath('data.buyer_checked_out_at', null)
            ->assertJsonPath('data.seller_checked_out_at', now('UTC')->toIso8601String())
            ->assertJsonPath('data.product.availability_status', 'reserved');

        $transaction->refresh();
        $this->assertSame('check_in', $transaction->status);
        $this->assertNull($transaction->buyer_checked_out_at);
        $this->assertNotNull($transaction->seller_checked_out_at);
        $this->assertSame('reserved', $product->fresh()->availability_status);
    }

    public function test_second_checkout_completes_transaction_and_marks_product_sold_out(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-01T03:00:00+00:00'));
        [$product, $transaction, $buyer, $seller] = $this->checkedInTransaction();

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-out")->assertOk();
        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/check-out")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.buyer_checked_out_at', now('UTC')->toIso8601String())
            ->assertJsonPath('data.seller_checked_out_at', now('UTC')->toIso8601String())
            ->assertJsonPath('data.product.availability_status', 'sold_out');

        $this->assertSame('completed', $transaction->fresh()->status);
        $this->assertNotNull($transaction->fresh()->buyer_checked_out_at);
        $this->assertNotNull($transaction->fresh()->seller_checked_out_at);
        $this->assertSame(
            $transaction->fresh()->seller_checked_out_at->toISOString(),
            $transaction->fresh()->completed_at->toISOString(),
        );
        $this->assertSame('sold_out', $product->fresh()->availability_status);
    }

    public function test_repeated_checkout_does_not_change_completed_at(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-01T03:00:00+00:00'));
        [$product, $transaction, $buyer, $seller] = $this->checkedInTransaction();

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-out")->assertOk();
        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/check-out")->assertOk();

        $completedAt = $transaction->fresh()->completed_at->toISOString();
        $this->travelTo(CarbonImmutable::parse('2027-01-01T03:01:00+00:00'));

        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/check-out")->assertConflict();

        $transaction->refresh();
        $this->assertSame('completed', $transaction->status);
        $this->assertSame($completedAt, $transaction->completed_at->toISOString());
        $this->assertSame('sold_out', $product->fresh()->availability_status);
    }

    public function test_buyer_cannot_submit_seller_checkout_timestamp(): void
    {
        [$product, $transaction, $buyer] = $this->checkedInTransaction();

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-out", [
            'seller_checked_out_at' => now()->toIso8601String(),
        ])->assertUnprocessable()->assertJsonValidationErrors('request');

        $this->assertSame('check_in', $transaction->fresh()->status);
        $this->assertNull($transaction->fresh()->buyer_checked_out_at);
        $this->assertNull($transaction->fresh()->seller_checked_out_at);
        $this->assertSame('reserved', $product->fresh()->availability_status);
    }

    public function test_seller_cannot_submit_buyer_checkout_timestamp(): void
    {
        [$product, $transaction, , $seller] = $this->checkedInTransaction();

        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/check-out", [
            'buyer_checked_out_at' => now()->toIso8601String(),
        ])->assertUnprocessable()->assertJsonValidationErrors('request');

        $this->assertSame('check_in', $transaction->fresh()->status);
        $this->assertNull($transaction->fresh()->buyer_checked_out_at);
        $this->assertNull($transaction->fresh()->seller_checked_out_at);
        $this->assertSame('reserved', $product->fresh()->availability_status);
    }

    public function test_same_party_cannot_check_out_twice(): void
    {
        [$product, $transaction, $buyer] = $this->checkedInTransaction();

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-out")->assertOk();
        $firstTimestamp = $transaction->fresh()->buyer_checked_out_at->toISOString();

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-out")->assertConflict();

        $this->assertSame('check_in', $transaction->fresh()->status);
        $this->assertSame($firstTimestamp, $transaction->fresh()->buyer_checked_out_at->toISOString());
        $this->assertSame('reserved', $product->fresh()->availability_status);
    }

    public function test_unrelated_user_cannot_check_out(): void
    {
        [$product, $transaction] = $this->checkedInTransaction();

        $this->actingAs(User::factory()->create())->postJson("/transaksi-cod/{$transaction->id}/check-out")
            ->assertForbidden();

        $this->assertSame('check_in', $transaction->fresh()->status);
        $this->assertNull($transaction->fresh()->buyer_checked_out_at);
        $this->assertNull($transaction->fresh()->seller_checked_out_at);
        $this->assertSame('reserved', $product->fresh()->availability_status);
    }

    public function test_guest_cannot_check_out(): void
    {
        [$product, $transaction] = $this->checkedInTransaction();

        $this->postJson("/transaksi-cod/{$transaction->id}/check-out")->assertUnauthorized();

        $this->assertSame('check_in', $transaction->fresh()->status);
        $this->assertNull($transaction->fresh()->buyer_checked_out_at);
        $this->assertNull($transaction->fresh()->seller_checked_out_at);
        $this->assertSame('reserved', $product->fresh()->availability_status);
    }

    public function test_non_check_in_statuses_cannot_check_out(): void
    {
        foreach (['pending', 'accepted', 'rejected', 'cancelled', 'expired', 'completed'] as $status) {
            $buyer = User::factory()->create();
            $product = $this->createProduct(User::factory()->create(), [
                'availability_status' => $status === 'completed' ? 'sold_out' : 'reserved',
            ]);
            $transaction = $this->createTransaction($product, $buyer, $this->createLocation(), [
                'status' => $status,
                'buyer_checked_in_at' => now()->subMinute(),
                'seller_checked_in_at' => now()->subMinute(),
            ]);

            $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-out")->assertConflict();

            $this->assertSame($status, $transaction->fresh()->status);
            $this->assertNull($transaction->fresh()->buyer_checked_out_at);
            $this->assertNull($transaction->fresh()->seller_checked_out_at);
            $this->assertSame($status === 'completed' ? 'sold_out' : 'reserved', $product->fresh()->availability_status);
        }
    }

    public function test_checkout_is_rejected_until_both_parties_checked_in(): void
    {
        $buyer = User::factory()->create();
        $product = $this->createProduct(User::factory()->create(), ['availability_status' => 'reserved']);
        $transaction = $this->createTransaction($product, $buyer, $this->createLocation(), [
            'status' => 'check_in',
            'buyer_checked_in_at' => now()->subMinute(),
        ]);

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-out")->assertConflict();

        $this->assertSame('check_in', $transaction->fresh()->status);
        $this->assertNull($transaction->fresh()->buyer_checked_out_at);
        $this->assertSame('reserved', $product->fresh()->availability_status);
    }

    public function test_checkout_is_rejected_when_neither_party_has_checked_in(): void
    {
        $buyer = User::factory()->create();
        $product = $this->createProduct(User::factory()->create(), ['availability_status' => 'reserved']);
        $transaction = $this->createTransaction($product, $buyer, $this->createLocation(), [
            'status' => 'check_in',
        ]);

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-out")->assertConflict();

        $this->assertSame('check_in', $transaction->fresh()->status);
        $this->assertNull($transaction->fresh()->buyer_checked_out_at);
        $this->assertNull($transaction->fresh()->seller_checked_out_at);
        $this->assertSame('reserved', $product->fresh()->availability_status);
    }

    public function test_second_checkout_completes_after_expiry_when_both_checked_in(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-01T03:00:00+00:00'));
        [$product, $transaction, $buyer, $seller] = $this->checkedInTransaction([
            'expires_at' => now('UTC')->subMinute(),
        ]);

        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-out")->assertOk();
        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/check-out")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.product.availability_status', 'sold_out');

        $this->assertSame('completed', $transaction->fresh()->status);
        $this->assertSame('sold_out', $product->fresh()->availability_status);
    }

    public function test_checkout_write_failure_rolls_back_timestamp_status_and_product(): void
    {
        [$product, $transaction, $buyer, $seller] = $this->checkedInTransaction();
        $this->actingAs($buyer)->postJson("/transaksi-cod/{$transaction->id}/check-out")->assertOk();
        $buyerTimestamp = $transaction->fresh()->buyer_checked_out_at->toISOString();

        Event::listen('eloquent.updating: '.Product::class, function (): void {
            throw new RuntimeException('Simulated checkout product update failure.');
        });

        $this->actingAs($seller)->postJson("/transaksi-cod/{$transaction->id}/check-out")->assertServerError();

        $transaction->refresh();
        $this->assertSame('check_in', $transaction->status);
        $this->assertSame($buyerTimestamp, $transaction->buyer_checked_out_at->toISOString());
        $this->assertNull($transaction->seller_checked_out_at);
        $this->assertSame('reserved', $product->fresh()->availability_status);
    }

    private function pendingTransaction(): array
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $product = $this->createProduct($seller);
        $transaction = $this->createTransaction($product, $buyer, $this->createLocation());

        return [$product, $transaction, $buyer, $seller];
    }

    private function futureLocalSchedule(): string
    {
        return now('Asia/Jakarta')->addDay()->format('Y-m-d\\TH:i');
    }

    private function checkedInTransaction(array $overrides = []): array
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $product = $this->createProduct($seller, ['availability_status' => 'reserved']);
        $transaction = $this->createTransaction($product, $buyer, $this->createLocation(), array_merge([
            'status' => 'check_in',
            'buyer_checked_in_at' => now()->subMinutes(2),
            'seller_checked_in_at' => now()->subMinute(),
        ], $overrides));

        return [$product, $transaction, $buyer, $seller];
    }

    private function createLocation(bool $active = true, string $name = 'Safe Zone Uji'): CampusLocation
    {
        return CampusLocation::query()->create([
            'name' => $name.' '.Str::lower(Str::random(5)),
            'description' => 'Lokasi pengujian.',
            'is_active' => $active,
        ]);
    }

    private function createProduct(User $seller, array $overrides = []): Product
    {
        $category = Category::query()->create([
            'name' => 'Kategori '.Str::random(5),
            'slug' => 'kategori-'.Str::lower(Str::random(8)),
            'is_active' => true,
        ]);

        $product = $seller->products()->make(array_merge([
            'category_id' => $category->id,
            'name' => 'Produk COD Uji',
            'slug' => 'produk-cod-'.Str::lower(Str::random(8)),
            'description' => 'Produk untuk pengujian COD.',
            'price' => 125000,
            'condition' => 'bekas_baik',
        ], $overrides));
        $product->forceFill(array_merge([
            'moderation_status' => 'approved',
            'availability_status' => 'available',
        ], array_intersect_key($overrides, array_flip([
            'moderation_status',
            'availability_status',
        ]))));
        $product->save();

        return $product;
    }

    private function createTransaction(Product $product, User $buyer, CampusLocation $location, array $overrides = []): Transaction
    {
        $transaction = new Transaction([
            'product_id' => $product->id,
            'campus_location_id' => $location->id,
            'scheduled_at' => CarbonImmutable::parse($this->futureLocalSchedule(), 'Asia/Jakarta')->utc(),
        ]);
        $transaction->forceFill(array_merge([
            'transaction_code' => 'COD-'.Str::upper(substr(str_replace('-', '', (string) Str::uuid()), 0, 26)),
            'buyer_id' => $buyer->id,
            'seller_id' => $product->user_id,
            'agreed_price' => $product->price,
            'status' => 'pending',
            'expires_at' => now()->addHours(24),
        ], $overrides))->save();

        return $transaction;
    }
}
