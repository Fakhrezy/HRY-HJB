<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique(); // HRY-YYYYMMDD-XXXX
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('email');
            $table->string('access_token', 32);
            $table->enum('type', ['retail', 'reseller_quick'])->default('retail');

            $table->string('recipient_name');
            $table->string('phone', 20);
            $table->text('address');
            $table->string('destination_id', 20);
            $table->string('destination_label');
            $table->unsignedInteger('total_weight_grams');

            $table->string('courier_code', 20);
            $table->string('courier_service', 50);
            $table->string('courier_name', 100);
            $table->unsignedInteger('shipping_cost');
            $table->string('shipping_etd', 50)->nullable();

            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('discount')->default(0);
            $table->unsignedInteger('total');
            $table->string('voucher_code', 50)->nullable();
            $table->text('notes')->nullable();

            $table->enum('status', [
                'awaiting_confirmation', 'pending_payment', 'paid', 'processing',
                'shipped', 'completed', 'cancelled', 'rejected', 'expired',
            ])->index();
            $table->timestamp('payment_expires_at')->nullable()->index();

            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('rejection_reason')->nullable();
            $table->string('tracking_number', 50)->nullable();

            $table->string('midtrans_snap_token')->nullable();
            $table->string('payment_url')->nullable();
            $table->string('midtrans_transaction_id')->nullable();
            $table->string('payment_type', 30)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            // snapshot: riwayat pesanan tidak berubah saat produk diedit
            $table->string('product_name');
            $table->string('color', 50);
            $table->string('size', 20);
            $table->unsignedInteger('unit_price');
            $table->unsignedInteger('qty');
            $table->unsignedInteger('line_total');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
