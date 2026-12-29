<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();

            $table->string('transaction_code', 30)->unique();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->foreignId('buyer_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('seller_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('campus_location_id')
                ->constrained('campus_locations')
                ->restrictOnDelete();

            $table->decimal('agreed_price', 12, 2);
            $table->dateTime('scheduled_at');
            $table->timestamp('expires_at')->nullable();

            $table->enum('status', [
                'pending',
                'accepted',
                'rejected',
                'check_in',
                'completed',
                'cancelled',
                'expired',
            ])->default('pending');

            $table->timestamp('buyer_checked_in_at')->nullable();
            $table->timestamp('seller_checked_in_at')->nullable();
            $table->timestamp('buyer_checked_out_at')->nullable();
            $table->timestamp('seller_checked_out_at')->nullable();

            $table->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('cancellation_reason')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->timestamp('created_at')
                ->nullable()
                ->useCurrent();

            $table->timestamp('updated_at')
                ->nullable()
                ->useCurrent()
                ->useCurrentOnUpdate();

            $table->index(['product_id', 'status']);
            $table->index(['buyer_id', 'status']);
            $table->index(['seller_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
