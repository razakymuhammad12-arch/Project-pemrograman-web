<?php

namespace App\Http\Controllers;

use App\Models\CampusLocation;
use App\Models\Product;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    /** Ambil daftar Safe Zone aktif untuk pilihan pengajuan COD. */
    public function locations()
    {
        return response()->json([
            'data' => CampusLocation::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'description']),
        ]);
    }

    /** Buat pengajuan COD dengan data transaksi yang ditetapkan server. */
    public function store(Request $request)
    {
        $allowedKeys = ['product_id', 'campus_location_id', 'scheduled_at', '_token', '_method'];
        $unexpectedKeys = array_diff($request->keys(), $allowedKeys);

        if ($unexpectedKeys !== []) {
            throw ValidationException::withMessages([
                'request' => 'Request hanya dapat memuat product_id, campus_location_id, dan scheduled_at.',
            ]);
        }

        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'campus_location_id' => [
                'required',
                'integer',
                Rule::exists('campus_locations', 'id')->where('is_active', true),
            ],
            'scheduled_at' => ['required', 'date_format:Y-m-d\\TH:i,Y-m-d\\TH:i:s'],
        ]);
        $scheduledAt = $this->scheduledAtUtc($validated['scheduled_at']);

        if ($scheduledAt->lessThanOrEqualTo(now('UTC'))) {
            throw ValidationException::withMessages([
                'scheduled_at' => 'Jadwal pertemuan harus berada di masa depan.',
            ]);
        }

        $transaction = DB::transaction(function () use ($request, $validated, $scheduledAt): Transaction|JsonResponse {
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($validated['product_id']);

            $buyer = $request->user();

            abort_unless((int) $product->user_id !== (int) $buyer->id, 403);

            if ($product->moderation_status !== 'approved' || $product->availability_status !== 'available') {
                return response()->json([
                    'message' => 'Produk tidak tersedia untuk pengajuan COD.',
                ], 409);
            }

            $location = CampusLocation::query()
                ->whereKey($validated['campus_location_id'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (!$location) {
                throw ValidationException::withMessages([
                    'campus_location_id' => 'Safe Zone tidak ditemukan atau sudah tidak aktif.',
                ]);
            }

            $now = CarbonImmutable::now('UTC');
            $activeTransactionExists = Transaction::query()
                ->where('product_id', $product->id)
                ->where(function ($query) use ($now): void {
                    $query->where(function ($query) use ($now): void {
                        $query->whereIn('status', ['accepted', 'check_in'])
                            ->where(function ($query) use ($now): void {
                                $query->whereNull('expires_at')
                                    ->orWhere('expires_at', '>', $now)
                                    ->orWhere(function ($query): void {
                                        $query->whereNotNull('buyer_checked_in_at')
                                            ->whereNotNull('seller_checked_in_at');
                                    });
                            });
                    })->orWhere(function ($query) use ($now): void {
                        $query->where('status', 'pending')
                            ->where(function ($query) use ($now): void {
                                $query->whereNull('expires_at')
                                    ->orWhere('expires_at', '>', $now);
                            });
                    });
                })
                ->exists();

            if ($activeTransactionExists) {
                return response()->json([
                    'message' => 'Produk sudah memiliki pengajuan COD yang masih aktif.',
                ], 409);
            }

            return $this->createTransactionWithUniqueCode(
                $product,
                $location,
                (int) $buyer->id,
                $scheduledAt,
                $now,
            );
        });

        if ($transaction instanceof JsonResponse) {
            return $transaction;
        }

        return response()->json([
            'data' => [
                'id' => $transaction->id,
                'transaction_code' => $transaction->transaction_code,
                'product_id' => $transaction->product_id,
                'campus_location_id' => $transaction->campus_location_id,
                'agreed_price' => $transaction->agreed_price,
                'scheduled_at' => $transaction->scheduled_at->utc()->toIso8601String(),
                'status' => $transaction->status,
                'expires_at' => $transaction->expires_at->utc()->toIso8601String(),
            ],
        ], 201);
    }

    /** Terima permintaan COD dan kunci produk untuk transaksi tersebut. */
    public function accept(Request $request, Transaction $transaction): JsonResponse
    {
        $this->ensureActionRequestHasNoExtraFields($request);

        $result = DB::transaction(function () use ($request, $transaction): array {
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($transaction->product_id);

            $lockedTransaction = Transaction::query()
                ->whereKey($transaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless((int) $lockedTransaction->product_id === (int) $product->id, 409);

            $this->ensureSellerCanProcess($request, $lockedTransaction, $product);

            if ($lockedTransaction->status !== 'pending') {
                abort(409, 'Transaksi ini sudah tidak menunggu keputusan penjual.');
            }

            $now = CarbonImmutable::now('UTC');

            if ($lockedTransaction->expires_at === null || $lockedTransaction->expires_at->lessThanOrEqualTo($now)) {
                abort(409, 'Batas waktu permintaan COD sudah berakhir.');
            }

            if ($lockedTransaction->scheduled_at->lessThanOrEqualTo($now)) {
                abort(409, 'Jadwal pertemuan sudah lewat.');
            }

            if ($product->availability_status !== 'available') {
                abort(409, 'Produk tidak lagi tersedia untuk diterima.');
            }

            $lockedTransaction->forceFill([
                'status' => 'accepted',
                'expires_at' => CarbonImmutable::instance($lockedTransaction->scheduled_at)
                    ->utc()
                    ->addHours(12),
            ])->save();

            $product->forceFill(['availability_status' => 'reserved'])->save();

            return [$lockedTransaction, $product];
        });

        return $this->actionResponse($result[0], $result[1]);
    }

    /** Tolak permintaan COD tanpa mengubah ketersediaan produk. */
    public function reject(Request $request, Transaction $transaction): JsonResponse
    {
        $this->ensureActionRequestHasNoExtraFields($request);

        $result = DB::transaction(function () use ($request, $transaction): array {
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($transaction->product_id);

            $lockedTransaction = Transaction::query()
                ->whereKey($transaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless((int) $lockedTransaction->product_id === (int) $product->id, 409);

            $this->ensureSellerCanProcess($request, $lockedTransaction, $product);

            if ($lockedTransaction->status !== 'pending') {
                abort(409, 'Transaksi ini sudah tidak menunggu keputusan penjual.');
            }

            if ($lockedTransaction->expires_at === null
                || $lockedTransaction->expires_at->lessThanOrEqualTo(CarbonImmutable::now('UTC'))) {
                abort(409, 'Batas waktu permintaan COD sudah berakhir.');
            }

            $lockedTransaction->forceFill(['status' => 'rejected'])->save();

            return [$lockedTransaction, $product];
        });

        return $this->actionResponse($result[0], $result[1]);
    }

    /** Batalkan transaksi pending atau accepted oleh salah satu pihak. */
    public function cancel(Request $request, Transaction $transaction): JsonResponse
    {
        $unexpectedKeys = array_diff($request->keys(), ['cancellation_reason', '_token', '_method']);

        if ($unexpectedKeys !== []) {
            throw ValidationException::withMessages([
                'request' => 'Request pembatalan hanya dapat memuat cancellation_reason.',
            ]);
        }

        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:16000', 'regex:/\S/u'],
        ]);
        $reason = trim($validated['cancellation_reason']);

        $result = DB::transaction(function () use ($request, $transaction, $reason): array {
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($transaction->product_id);

            $lockedTransaction = Transaction::query()
                ->whereKey($transaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless((int) $lockedTransaction->product_id === (int) $product->id, 409);

            $actorId = (int) $request->user()->id;
            abort_unless(
                (int) $lockedTransaction->buyer_id === $actorId
                    || (int) $lockedTransaction->seller_id === $actorId,
                403
            );

            if (!in_array($lockedTransaction->status, ['pending', 'accepted'], true)) {
                abort(409, 'Transaksi dengan status ini tidak dapat dibatalkan.');
            }

            $lockedTransaction->forceFill([
                'status' => 'cancelled',
                'cancelled_by' => $actorId,
                'cancellation_reason' => $reason,
            ])->save();

            if (!$this->hasActiveTransactionsForProduct($product->id, CarbonImmutable::now('UTC'))) {
                $product->forceFill(['availability_status' => 'available'])->save();
            }

            return [$lockedTransaction, $product];
        });

        return response()->json([
            'data' => [
                'id' => $result[0]->id,
                'transaction_code' => $result[0]->transaction_code,
                'status' => $result[0]->status,
                'product' => [
                    'id' => $result[1]->id,
                    'availability_status' => $result[1]->availability_status,
                ],
            ],
        ]);
    }

    /** Catat check-in pembeli atau penjual satu kali berdasarkan akun login. */
    public function checkIn(Request $request, Transaction $transaction): JsonResponse
    {
        $unexpectedKeys = array_diff($request->keys(), ['_token', '_method']);

        if ($unexpectedKeys !== []) {
            throw ValidationException::withMessages([
                'request' => 'Request check-in tidak menerima field tambahan.',
            ]);
        }

        $checkedInTransaction = DB::transaction(function () use ($request, $transaction): Transaction {
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($transaction->product_id);

            $lockedTransaction = Transaction::query()
                ->whereKey($transaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless((int) $lockedTransaction->product_id === (int) $product->id, 409);

            $actorId = (int) $request->user()->id;

            if ((int) $lockedTransaction->buyer_id === $actorId) {
                $timestampColumn = 'buyer_checked_in_at';
            } elseif ((int) $lockedTransaction->seller_id === $actorId) {
                $timestampColumn = 'seller_checked_in_at';
            } else {
                abort(403);
            }

            if (!in_array($lockedTransaction->status, ['accepted', 'check_in'], true)) {
                abort(409, 'Transaksi dengan status ini tidak dapat check-in.');
            }

            $now = CarbonImmutable::now('UTC');
            $bothPartiesCheckedIn = $lockedTransaction->buyer_checked_in_at !== null
                && $lockedTransaction->seller_checked_in_at !== null;

            if (!$bothPartiesCheckedIn
                && $lockedTransaction->expires_at !== null
                && $lockedTransaction->expires_at->lessThanOrEqualTo($now)) {
                abort(409, 'Batas waktu transaksi sudah berakhir.');
            }

            if ($lockedTransaction->{$timestampColumn} !== null) {
                abort(409, 'Pihak ini sudah melakukan check-in.');
            }

            $lockedTransaction->forceFill([
                $timestampColumn => $now,
                'status' => 'check_in',
            ])->save();

            return $lockedTransaction;
        });

        return response()->json([
            'data' => [
                'id' => $checkedInTransaction->id,
                'transaction_code' => $checkedInTransaction->transaction_code,
                'status' => $checkedInTransaction->status,
                'buyer_checked_in_at' => $checkedInTransaction->buyer_checked_in_at?->utc()->toIso8601String(),
                'seller_checked_in_at' => $checkedInTransaction->seller_checked_in_at?->utc()->toIso8601String(),
            ],
        ]);
    }

    /** Catat checkout masing-masing pihak dan selesaikan transaksi pada checkout kedua. */
    public function checkOut(Request $request, Transaction $transaction): JsonResponse
    {
        $unexpectedKeys = array_diff($request->keys(), ['_token', '_method']);

        if ($unexpectedKeys !== []) {
            throw ValidationException::withMessages([
                'request' => 'Request checkout tidak menerima field tambahan.',
            ]);
        }

        [$checkedOutTransaction, $product] = DB::transaction(function () use ($request, $transaction): array {
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($transaction->product_id);

            $lockedTransaction = Transaction::query()
                ->whereKey($transaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless((int) $lockedTransaction->product_id === (int) $product->id, 409);

            $actorId = (int) $request->user()->id;

            if ((int) $lockedTransaction->buyer_id === $actorId) {
                $timestampColumn = 'buyer_checked_out_at';
                $otherTimestampColumn = 'seller_checked_out_at';
            } elseif ((int) $lockedTransaction->seller_id === $actorId) {
                $timestampColumn = 'seller_checked_out_at';
                $otherTimestampColumn = 'buyer_checked_out_at';
            } else {
                abort(403);
            }

            if ($lockedTransaction->status !== 'check_in') {
                abort(409, 'Transaksi belum berada pada tahap check-in.');
            }

            if ($lockedTransaction->buyer_checked_in_at === null
                || $lockedTransaction->seller_checked_in_at === null) {
                abort(409, 'Kedua pihak harus check-in sebelum checkout.');
            }

            if ($lockedTransaction->{$timestampColumn} !== null) {
                abort(409, 'Pihak ini sudah melakukan checkout.');
            }

            $checkoutAt = CarbonImmutable::now('UTC');
            $updates = [$timestampColumn => $checkoutAt];

            if ($lockedTransaction->{$otherTimestampColumn} !== null) {
                $updates['status'] = 'completed';
                $updates['completed_at'] = $checkoutAt;
            }

            $lockedTransaction->forceFill($updates)->save();

            if ($lockedTransaction->status === 'completed') {
                $product->forceFill(['availability_status' => 'sold_out'])->save();
            }

            return [$lockedTransaction, $product];
        });

        return response()->json([
            'data' => [
                'id' => $checkedOutTransaction->id,
                'transaction_code' => $checkedOutTransaction->transaction_code,
                'status' => $checkedOutTransaction->status,
                'buyer_checked_out_at' => $checkedOutTransaction->buyer_checked_out_at?->utc()->toIso8601String(),
                'seller_checked_out_at' => $checkedOutTransaction->seller_checked_out_at?->utc()->toIso8601String(),
                'product' => [
                    'id' => $product->id,
                    'availability_status' => $product->availability_status,
                ],
            ],
        ]);
    }

    private function ensureActionRequestHasNoExtraFields(Request $request): void
    {
        $unexpectedKeys = array_diff($request->keys(), ['_token', '_method']);

        if ($unexpectedKeys !== []) {
            throw ValidationException::withMessages([
                'request' => 'Request aksi COD tidak menerima field tambahan.',
            ]);
        }
    }

    private function ensureSellerCanProcess(Request $request, Transaction $transaction, Product $product): void
    {
        $actorId = (int) $request->user()->id;

        abort_unless(
            (int) $transaction->seller_id === $actorId
                && (int) $transaction->buyer_id !== $actorId
                && (int) $product->user_id === (int) $transaction->seller_id,
            403
        );
    }

    /** Gunakan definisi transaksi aktif yang sama dengan pengajuan COD. */
    private function hasActiveTransactionsForProduct(int $productId, CarbonImmutable $now): bool
    {
        return Transaction::query()
            ->where('product_id', $productId)
            ->where(function ($query) use ($now): void {
                $query->where(function ($query) use ($now): void {
                    $query->whereIn('status', ['accepted', 'check_in'])
                        ->where(function ($query) use ($now): void {
                            $query->whereNull('expires_at')
                                ->orWhere('expires_at', '>', $now)
                                ->orWhere(function ($query): void {
                                    $query->whereNotNull('buyer_checked_in_at')
                                        ->whereNotNull('seller_checked_in_at');
                                });
                        });
                })->orWhere(function ($query) use ($now): void {
                    $query->where('status', 'pending')
                        ->where(function ($query) use ($now): void {
                            $query->whereNull('expires_at')
                                ->orWhere('expires_at', '>', $now);
                        });
                });
            })
            ->exists();
    }

    private function actionResponse(Transaction $transaction, Product $product): JsonResponse
    {
        return response()->json([
            'data' => [
                'id' => $transaction->id,
                'transaction_code' => $transaction->transaction_code,
                'status' => $transaction->status,
                'scheduled_at' => $transaction->scheduled_at->utc()->toIso8601String(),
                'expires_at' => $transaction->expires_at?->utc()->toIso8601String(),
                'product' => [
                    'id' => $product->id,
                    'availability_status' => $product->availability_status,
                ],
            ],
        ]);
    }

    private function createTransactionWithUniqueCode(
        Product $product,
        CampusLocation $location,
        int $buyerId,
        CarbonImmutable $scheduledAt,
        CarbonImmutable $now,
    ): Transaction {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $transaction = new Transaction([
                'product_id' => $product->id,
                'campus_location_id' => $location->id,
                'scheduled_at' => $scheduledAt,
            ]);
            $transaction->forceFill([
                'transaction_code' => $this->newTransactionCode(),
                'buyer_id' => $buyerId,
                'seller_id' => $product->user_id,
                'agreed_price' => $product->price,
                'status' => 'pending',
                'expires_at' => $now->copy()->addHours(24),
            ]);

            try {
                DB::transaction(static function () use ($transaction): void {
                    $transaction->save();
                });

                return $transaction;
            } catch (QueryException $exception) {
                if (!$this->isTransactionCodeCollision($exception) || $attempt === 5) {
                    throw $exception;
                }
            }
        }

        throw new \RuntimeException('Tidak dapat membuat kode transaksi unik.');
    }

    private function newTransactionCode(): string
    {
        return 'COD-'.Str::upper(substr(str_replace('-', '', (string) Str::uuid()), 0, 26));
    }

    private function isTransactionCodeCollision(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverMessage = strtolower((string) ($exception->errorInfo[2] ?? ''));

        return in_array($sqlState, ['23000', '23505'], true)
            && str_contains($driverMessage, 'transaction_code');
    }

    private function scheduledAtUtc(string $value): CarbonImmutable
    {
        $format = strlen($value) === 16 ? '!Y-m-d\\TH:i' : '!Y-m-d\\TH:i:s';

        return CarbonImmutable::createFromFormat($format, $value, 'Asia/Jakarta')->utc();
    }
}
