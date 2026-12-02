<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // FR-47: unik (varian, phone) selama notified_at null, dicek di aplikasi.
        Schema::create('restock_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone', 20);
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['product_variant_id', 'notified_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restock_requests');
    }
};
