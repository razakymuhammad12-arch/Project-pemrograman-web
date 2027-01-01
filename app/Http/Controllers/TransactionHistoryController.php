<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TransactionHistoryController extends Controller
{
    private const STATUSES = [
        'pending',
        'accepted',
        'check_in',
        'completed',
        'rejected',
        'cancelled',
        'expired',
    ];

    private const HISTORY_STATUSES = ['completed', 'rejected', 'cancelled', 'expired'];

    /** Tampilkan transaksi yang melibatkan pengguna yang sedang login. */
    public function index(Request $request): JsonResponse
    {
        $filters = $this->validatedFilters($request);
        $userId = (int) $request->user()->id;

        $transactions = $this->transactionQuery()
            ->where(function (Builder $query) use ($userId): void {
                $query->where('buyer_id', $userId)
                    ->orWhere('seller_id', $userId);
            });

        return response()->json(
            $this->applyFilters($transactions, $filters)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate($filters['per_page'] ?? 15)
                ->through(fn (Transaction $transaction): array => $this->transactionPayload($transaction, $userId))
        );
    }

    /** Tampilkan detail transaksi milik pengguna yang sedang login. */
    public function show(Request $request, int $transaction): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $record = $this->transactionQuery()
            ->whereKey($transaction)
            ->where(function (Builder $query) use ($userId): void {
                $query->where('buyer_id', $userId)
                    ->orWhere('seller_id', $userId);
            })
            ->firstOrFail();

        return response()->json([
            'data' => $this->transactionPayload($record, $userId),
        ]);
    }

    /** Tampilkan seluruh riwayat transaksi untuk Admin. */
    public function adminIndex(Request $request): JsonResponse
    {
        $filters = $this->validatedFilters($request);

        return response()->json(
            $this->applyFilters($this->transactionQuery(), $filters)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate($filters['per_page'] ?? 15)
                ->through(fn (Transaction $transaction): array => $this->transactionPayload($transaction, null))
        );
    }

    /** Tampilkan detail transaksi untuk Admin. */
    public function adminShow(int $transaction): JsonResponse
    {
        $record = $this->transactionQuery()->whereKey($transaction)->firstOrFail();

        return response()->json([
            'data' => $this->transactionPayload($record, null),
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'status' => ['sometimes', 'required', Rule::in(self::STATUSES)],
            'scope' => ['sometimes', 'required', Rule::in(['active', 'history'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
    }

    private function applyFilters(Builder $query, array $filters): Builder
    {
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $now = CarbonImmutable::now('UTC');

        if (($filters['scope'] ?? null) === 'active') {
            $query->where(function (Builder $scope) use ($now): void {
                $scope->where(function (Builder $pending) use ($now): void {
                    $pending->where('status', 'pending')
                        ->where(function (Builder $expiry) use ($now): void {
                            $expiry->whereNull('expires_at')
                                ->orWhere('expires_at', '>', $now);
                        });
                })->orWhere(function (Builder $accepted) use ($now): void {
                    $accepted->whereIn('status', ['accepted', 'check_in'])
                        ->where(function (Builder $expiryOrBothCheckedIn) use ($now): void {
                            $expiryOrBothCheckedIn->whereNull('expires_at')
                                ->orWhere('expires_at', '>', $now)
                                ->orWhere(function (Builder $bothCheckedIn): void {
                                    $bothCheckedIn->whereNotNull('buyer_checked_in_at')
                                        ->whereNotNull('seller_checked_in_at');
                                });
                        });
                });
            });
        } elseif (($filters['scope'] ?? null) === 'history') {
            $query->where(function (Builder $scope) use ($now): void {
                $scope->whereIn('status', self::HISTORY_STATUSES)
                    ->orWhere(function (Builder $expired) use ($now): void {
                        $expired->where('expires_at', '<=', $now)
                            ->where(function (Builder $status) use ($now): void {
                                $status->where('status', 'pending')
                                    ->orWhere(function (Builder $accepted) use ($now): void {
                                        $accepted->whereIn('status', ['accepted', 'check_in'])
                                            ->where(function (Builder $notBothCheckedIn): void {
                                                $notBothCheckedIn->whereNull('buyer_checked_in_at')
                                                    ->orWhereNull('seller_checked_in_at');
                                            });
                                    });
                            });
                    });
            });
        }

        return $query;
    }

    private function transactionQuery(): Builder
    {
        return Transaction::query()->with([
            'product:id,name,slug,condition,moderation_status,availability_status,deleted_at',
            'buyer:id,name,user_type',
            'seller:id,name,user_type',
            'campusLocation:id,name,description',
            'cancelledBy:id,name,user_type',
        ]);
    }

    private function transactionPayload(Transaction $transaction, ?int $viewerId): array
    {
        $role = $viewerId === null
            ? 'admin'
            : ((int) $transaction->buyer_id === $viewerId ? 'buyer' : 'seller');

        return [
            'id' => $transaction->id,
            'transaction_code' => $transaction->transaction_code,
            'status' => $transaction->status,
            'viewer_role' => $role,
            'product_id' => $transaction->product_id,
            'product' => $transaction->product ? [
                'id' => $transaction->product->id,
                'name' => $transaction->product->name,
                'slug' => $transaction->product->slug,
                'condition' => $transaction->product->condition,
                'moderation_status' => $transaction->product->moderation_status,
                'availability_status' => $transaction->product->availability_status,
            ] : null,
            'agreed_price' => $transaction->agreed_price,
            'buyer' => $this->personPayload($transaction->buyer),
            'seller' => $this->personPayload($transaction->seller),
            'campus_location' => $transaction->campusLocation ? [
                'id' => $transaction->campusLocation->id,
                'name' => $transaction->campusLocation->name,
                'description' => $transaction->campusLocation->description,
            ] : null,
            'scheduled_at' => $transaction->scheduled_at?->utc()->toIso8601String(),
            'created_at' => $transaction->created_at?->utc()->toIso8601String(),
            'expires_at' => $transaction->expires_at?->utc()->toIso8601String(),
            'buyer_checked_in_at' => $transaction->buyer_checked_in_at?->utc()->toIso8601String(),
            'seller_checked_in_at' => $transaction->seller_checked_in_at?->utc()->toIso8601String(),
            'buyer_checked_out_at' => $transaction->buyer_checked_out_at?->utc()->toIso8601String(),
            'seller_checked_out_at' => $transaction->seller_checked_out_at?->utc()->toIso8601String(),
            'completed_at' => $transaction->completed_at?->utc()->toIso8601String(),
            'cancellation_reason' => $transaction->cancellation_reason,
            'cancelled_by' => $this->personPayload($transaction->cancelledBy),
        ];
    }

    private function personPayload(?\App\Models\User $user): ?array
    {
        if (!$user) {
            return null;
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'user_type' => $user->user_type,
        ];
    }
}
