<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ProductImageProcessor;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProductImageController extends Controller
{
    public function __construct(private readonly ProductImageProcessor $processor)
    {
    }

    /** Simpan gambar baru setelah semua file berhasil diproses. */
    public function store(Request $request, Product $product): JsonResponse
    {
        $this->authorizeOwner($request, $product);

        $validated = $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:5'],
            'images.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $paths = [];

        try {
            foreach ($validated['images'] as $index => $file) {
                $paths[] = $this->processor->store($file, $product->id, "images.$index");
            }

            $images = DB::transaction(function () use ($request, $product, $paths): Collection {
                $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->id);
                $this->authorizeOwner($request, $lockedProduct);

                $existing = $lockedProduct->images()
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($existing->count() + count($paths) > 5) {
                    throw ValidationException::withMessages([
                        'images' => 'Maksimal lima gambar per produk.',
                    ]);
                }

                $this->normalizeImageOrder($existing);

                if ($existing->isNotEmpty()) {
                    $primary = $existing->first(fn (ProductImage $image): bool => $image->is_primary)
                        ?? $existing->first();

                    foreach ($existing as $record) {
                        $shouldBePrimary = (int) $record->id === (int) $primary->id;

                        if ($record->is_primary !== $shouldBePrimary) {
                            $record->forceFill(['is_primary' => $shouldBePrimary])->save();
                        }
                    }
                }

                foreach ($paths as $index => $path) {
                    $lockedProduct->images()->create([
                        'image_path' => $path,
                        'is_primary' => $existing->isEmpty() && $index === 0,
                        'sort_order' => $existing->count() + $index,
                    ]);
                }

                $this->applyImageModeration($lockedProduct);

                return $lockedProduct->images()
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();
            });
        } catch (Throwable $exception) {
            $this->cleanupStagedFiles($paths, $product->id);
            throw $exception;
        }

        return response()->json([
            'images' => $images->map(fn (ProductImage $image): array => $this->imagePayload($product, $image)),
            'moderation_status' => $product->fresh()->moderation_status,
        ], 201);
    }

    /** Ganti file satu gambar milik produk. */
    public function replace(Request $request, Product $product, int $image,): JsonResponse
    {
        $this->authorizeOwner($request, $product);
        $product->images()->whereKey($image)->firstOrFail();

        $validated = $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $newPath = $this->processor->store($validated['image'], $product->id);

        try {
            [$updatedImage, $oldPath] = DB::transaction(function () use ($request, $product, $image, $newPath): array {
                $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->id);
                $this->authorizeOwner($request, $lockedProduct);
                $lockedImage = $lockedProduct->images()->whereKey($image)->lockForUpdate()->firstOrFail();
                $oldPath = $lockedImage->image_path;

                $lockedImage->forceFill(['image_path' => $newPath])->save();
                $this->applyImageModeration($lockedProduct);

                return [$lockedImage->fresh(), $oldPath];
            });
        } catch (Throwable $exception) {
            $this->cleanupStagedFiles([$newPath], $product->id);
            throw $exception;
        }

        $cleanupPending = !$this->processor->delete($oldPath, $product->id);

        if ($cleanupPending) {
            $this->logOrphanFile($oldPath, $product->id, $updatedImage->id);
        }

        return response()->json([
            'image' => $this->imagePayload($product, $updatedImage),
            'moderation_status' => $product->fresh()->moderation_status,
            'cleanup_pending' => $cleanupPending,
        ]);
    }

    /** Pilih satu gambar utama dalam transaksi. */
    public function setPrimary(Request $request, Product $product, int $image): JsonResponse
    {
        $this->authorizeOwner($request, $product);

        $images = DB::transaction(function () use ($request, $product, $image): Collection {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->id);
            $this->authorizeOwner($request, $lockedProduct);
            $lockedImages = $lockedProduct->images()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $selected = $lockedImages->first(fn (ProductImage $record): bool => (int) $record->id === $image);

            abort_unless($selected, 404);

            $changed = false;

            foreach ($lockedImages as $candidate) {
                $shouldBePrimary = (int) $candidate->id === (int) $selected->id;

                if ($candidate->is_primary !== $shouldBePrimary) {
                    $candidate->forceFill(['is_primary' => $shouldBePrimary])->save();
                    $changed = true;
                }
            }

            if ($changed) {
                $this->applyImageModeration($lockedProduct);
            }

            return $lockedProduct->images()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        });

        return response()->json([
            'images' => $images->map(fn (ProductImage $record): array => $this->imagePayload($product, $record)),
            'moderation_status' => $product->fresh()->moderation_status,
        ]);
    }

    /** Hapus gambar dan promosikan gambar berikutnya jika perlu. */
    public function destroy(Request $request, Product $product, int $image): JsonResponse
    {
        $this->authorizeOwner($request, $product);

        [$path, $deletedId] = DB::transaction(function () use ($request, $product, $image): array {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->id);
            $this->authorizeOwner($request, $lockedProduct);
            $images = $lockedProduct->images()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $target = $images->first(fn (ProductImage $record): bool => (int) $record->id === $image);

            abort_unless($target, 404);

            $path = $target->image_path;
            $deletedId = $target->id;
            $target->delete();

            $remaining = $images->reject(fn (ProductImage $record): bool => (int) $record->id === (int) $deletedId);

            if ($remaining->isNotEmpty()) {
                $primaryId = $remaining->first()->id;

                $remaining->each(function (ProductImage $record) use ($primaryId): void {
                    $isPrimary = (int) $record->id === (int) $primaryId;

                    if ($record->is_primary !== $isPrimary) {
                        $record->forceFill(['is_primary' => $isPrimary])->save();
                    }
                });
            }

            $this->applyImageModeration($lockedProduct);

            return [$path, $deletedId];
        });

        $cleanupPending = !$this->processor->delete($path, $product->id);

        if ($cleanupPending) {
            $this->logOrphanFile($path, $product->id, $deletedId);
        }

        return response()->json([
            'deleted_image_id' => $deletedId,
            'moderation_status' => $product->fresh()->moderation_status,
            'cleanup_pending' => $cleanupPending,
        ]);
    }

    /** Sajikan file privat dengan pemeriksaan status dan hak akses. */
    public function content(Request $request, Product $product, int $image)
    {
        $record = $product->images()->whereKey($image)->firstOrFail();
        $user = $request->user();
        $canView = $product->moderation_status === 'approved'
            || ($user && ((int) $user->id === (int) $product->user_id || $user->role === 'admin'));

        abort_unless($canView, 404);

        $mime = $this->processor->mimeType($record->image_path, $product->id);
        $stream = $this->processor->readStream($record->image_path, $product->id);

        abort_unless($mime && is_resource($stream), 404);

        return response()->stream(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline; filename="product-image-'.$record->id.'"',
        ]);
    }

    private function authorizeOwner(Request $request, Product $product): void
    {
        $user = $request->user();

        abort_unless($user && (int) $user->id === (int) $product->user_id, 403);
    }

    private function applyImageModeration(Product $product): void
    {
        if ($product->moderation_status === 'approved') {
            $product->forceFill(['moderation_status' => 'pending'])->save();
        } elseif ($product->moderation_status === 'rejected') {
            $product->forceFill([
                'moderation_status' => 'pending',
                'rejection_reason' => null,
                'moderated_by' => null,
                'moderated_at' => null,
            ])->save();
        }
    }

    private function normalizeImageOrder(Collection $images): void
    {
        foreach ($images->values() as $index => $image) {
            if ($image->sort_order !== $index) {
                $image->forceFill(['sort_order' => $index])->save();
            }
        }
    }

    private function cleanupStagedFiles(array $paths, int $productId): void
    {
        foreach ($paths as $path) {
            if (!$this->processor->delete($path, $productId)) {
                $this->logOrphanFile($path, $productId);
            }
        }
    }

    private function logOrphanFile(string $path, int $productId, ?int $imageId = null): void
    {
        Log::warning('Cleanup file gambar gagal; file dicatat sebagai yatim.', [
            'product_id' => $productId,
            'image_id' => $imageId,
            'path' => $path,
            'disk' => 'local',
        ]);
    }

    private function imagePayload(Product $product, ProductImage $image): array
    {
        return [
            'id' => $image->id,
            'content_url' => route('produk.images.content', [
                'product' => $product->id,
                'image' => $image->id,
            ]),
            'is_primary' => $image->is_primary,
            'sort_order' => $image->sort_order,
        ];
    }
}
