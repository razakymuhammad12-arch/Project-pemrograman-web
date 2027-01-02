<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectProductRequest;
use App\Models\Product;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductModerationController extends Controller
{
    public function approve(Request $request, Product $product): JsonResponse
    {
        $this->ensureOnlyAllowedKeys($request, []);

        return $this->moderate($request, $product, 'approved');
    }

    public function reject(RejectProductRequest $request, Product $product): JsonResponse
    {
        $reason = trim($request->validated('rejection_reason'));

        return $this->moderate($request, $product, 'rejected', $reason);
    }

    private function moderate(
        Request $request,
        Product $product,
        string $status,
        ?string $reason = null,
    ): JsonResponse {
        $moderatedProduct = DB::transaction(function () use ($request, $product, $status, $reason): Product {
            $lockedProduct = Product::query()
                ->lockForUpdate()
                ->findOrFail($product->id);

            abort_unless($lockedProduct->moderation_status === 'pending', 409, 'Produk tidak lagi menunggu moderasi.');

            $now = CarbonImmutable::now('UTC');

            abort_if(
                $this->hasActiveCodTransaction($lockedProduct, $now),
                409,
                'Produk memiliki transaksi COD aktif dan belum dapat dimoderasi.'
            );

            $lockedProduct->forceFill([
                'moderation_status' => $status,
                'moderated_by' => $request->user()->id,
                'moderated_at' => $now,
                'rejection_reason' => $reason,
            ])->save();

            return $lockedProduct;
        });

        return response()->json([
            'data' => [
                'id' => $moderatedProduct->id,
                'moderation_status' => $moderatedProduct->moderation_status,
                'moderated_by' => $moderatedProduct->moderated_by,
                'moderated_at' => $moderatedProduct->moderated_at?->utc()->toIso8601String(),
                'rejection_reason' => $moderatedProduct->rejection_reason,
                'availability_status' => $moderatedProduct->availability_status,
            ],
        ]);
    }

    /** Gunakan definisi transaksi aktif yang sama dengan pengajuan COD. */
    private function hasActiveCodTransaction(Product $product, CarbonImmutable $now): bool
    {
        return Transaction::query()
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
    }

    private function ensureOnlyAllowedKeys(Request $request, array $allowed): void
    {
        $unexpectedKeys = array_diff($request->keys(), [...$allowed, '_token', '_method']);

        if ($unexpectedKeys !== []) {
            throw ValidationException::withMessages([
                'request' => 'Request moderasi tidak menerima field tambahan.',
            ]);
        }
    }
}
