<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Closure;

class ProductController extends Controller
{
    /** Tampilkan produk yang disetujui dan produk milik pengguna yang login. */
    public function index(): JsonResponse
    {
        $products = Product::query()
            ->with(['category', 'images'])
            ->where(function ($query): void {
                $query->where('moderation_status', 'approved');

                if (Auth::check()) {
                    $query->orWhere('user_id', Auth::id());
                }
            })
            ->latest()
            ->paginate(12);

        $products->through(fn (Product $product): array => $this->productPayload($product));

        return response()->json($products);
    }

    /** Tampilkan detail produk yang disetujui atau milik pengguna yang login. */
    public function show(Product $product): JsonResponse
    {
        abort_unless(
            $product->moderation_status === 'approved' || $product->user_id === Auth::id(),
            404
        );

        return response()->json($this->productPayload($product->load(['category', 'images'])));
    }

    /** Simpan produk baru dengan status moderasi pending. */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('is_active', true),
            ],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:16000'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'condition' => ['required', Rule::in([
                'baru',
                'bekas_seperti_baru',
                'bekas_baik',
                'bekas_cukup',
            ])],
        ]);

        $product = new Product($validated);
        $product->forceFill([
            'moderation_status' => 'pending',
            'availability_status' => 'available',
        ]);
        $this->saveWithUniqueSlug(
            $product,
            $validated['name'],
            fn () => $request->user()->products()->save($product),
        );

        return response()->json($this->productPayload($product->load(['category', 'images'])), 201);
    }

    /** Perbarui data produk setelah memastikan produk dimiliki pengguna. */
    public function update(Request $request, Product $product): JsonResponse
    {
        abort_unless($product->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'category_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('is_active', true),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'description' => ['sometimes', 'required', 'string', 'max:16000'],
            'price' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'condition' => ['sometimes', 'required', Rule::in([
                'baru',
                'bekas_seperti_baru',
                'bekas_baik',
                'bekas_cukup',
            ])],
        ]);

        if ($validated === []) {
            throw ValidationException::withMessages([
                'product' => 'Kirim setidaknya satu field produk yang dapat diubah.',
            ]);
        }

        $product->fill($validated);

        if ($product->moderation_status === 'rejected') {
            $product->forceFill([
                'moderation_status' => 'pending',
                'rejection_reason' => null,
                'moderated_by' => null,
                'moderated_at' => null,
            ]);
        }

        if (array_key_exists('name', $validated)) {
            $this->saveWithUniqueSlug(
                $product,
                $validated['name'],
                fn () => $product->save(),
                $product->id,
            );
        } else {
            $product->save();
        }

        return response()->json($this->productPayload($product->load(['category', 'images'])));
    }

    /** Hapus produk milik pengguna dengan soft delete. */
    public function destroy(Request $request, Product $product): JsonResponse
    {
        abort_unless($product->user_id === $request->user()->id, 403);

        $product->delete();

        return response()->json(null, 204);
    }

    /** Simpan slug unik dan ulangi jika benturan terjadi saat insert atau update. */
    private function saveWithUniqueSlug(
        Product $product,
        string $name,
        Closure $save,
        ?int $ignoreProductId = null,
    ): void
    {
        $baseSlug = Str::slug($name) ?: 'produk';
        $baseSlug = substr($baseSlug, 0, 180);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $suffix = $attempt === 0 ? '' : '-'.Str::lower(Str::random(8));
            $slug = rtrim(substr($baseSlug, 0, 180 - strlen($suffix)), '-').$suffix;

            if (Product::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreProductId !== null, fn ($query) => $query->where('id', '!=', $ignoreProductId))
                ->exists()) {
                continue;
            }

            $product->slug = $slug;

            try {
                $save();

                return;
            } catch (QueryException $exception) {
                if (!$this->isSlugCollision($exception)) {
                    throw $exception;
                }
            }
        }

        throw ValidationException::withMessages([
            'name' => 'Slug produk bertabrakan. Ubah nama produk lalu coba kembali.',
        ]);
    }

    /** Pastikan hanya konflik unique slug yang dicoba ulang. */
    private function isSlugCollision(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $message = strtolower($exception->getMessage());

        return in_array($sqlState, ['23000', '23505'], true)
            && str_contains($message, 'slug');
    }

    /** Pilih field produk yang boleh keluar dalam respons publik. */
    private function productPayload(Product $product): array
    {
        return [
            'id' => $product->id,
            'category_id' => $product->category_id,
            'name' => $product->name,
            'slug' => $product->slug,
            'description' => $product->description,
            'price' => $product->price,
            'condition' => $product->condition,
            'moderation_status' => $product->moderation_status,
            'availability_status' => $product->availability_status,
            'category' => $product->category ? [
                'id' => $product->category->id,
                'name' => $product->category->name,
                'slug' => $product->category->slug,
            ] : null,
            'images' => $product->images->map(fn ($image): array => [
                'id' => $image->id,
                'content_url' => route('produk.images.content', [
                    'product' => $product->id,
                    'image' => $image->id,
                ]),
                'is_primary' => $image->is_primary,
                'sort_order' => $image->sort_order,
            ])->values(),
            'created_at' => $product->created_at,
            'updated_at' => $product->updated_at,
        ];
    }
}
