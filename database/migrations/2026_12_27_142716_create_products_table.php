<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete();

            $table->string('name', 150);
            $table->string('slug', 180)->unique();
            $table->text('description');
            $table->decimal('price', 12, 2);

            $table->enum('condition', [
                'baru',
                'bekas_seperti_baru',
                'bekas_baik',
                'bekas_cukup',
            ]);

            $table->enum('moderation_status', [
                'pending',
                'approved',
                'rejected',
            ])->default('pending');

            $table->enum('availability_status', [
                'available',
                'reserved',
                'sold_out',
                'archived',
            ])->default('available');

            $table->foreignId('moderated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('moderated_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->timestamp('created_at')
                ->nullable()
                ->useCurrent();

            $table->timestamp('updated_at')
                ->nullable()
                ->useCurrent()
                ->useCurrentOnUpdate();

            $table->timestamp('deleted_at')->nullable();

            $table->index(
                [
                    'moderation_status',
                    'availability_status',
                    'category_id',
                    'price',
                ],
                'products_status_avail_cat_price_idx'
            );

            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
