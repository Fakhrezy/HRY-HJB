<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reseller_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->decimal('discount_percent', 5, 2);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['customer', 'reseller', 'admin'])->default('customer')->after('email');
            $table->string('phone', 20)->nullable()->after('role');
            $table->text('address')->nullable()->after('phone');
            $table->string('destination_id')->nullable()->after('address');
            $table->string('destination_label')->nullable()->after('destination_id');
            $table->enum('reseller_status', ['pending', 'approved', 'rejected'])->nullable()->after('destination_label');
            $table->foreignId('reseller_level_id')->nullable()->after('reseller_status')->constrained()->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('reseller_level_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reseller_level_id');
            $table->dropColumn(['role', 'phone', 'address', 'destination_id', 'destination_label', 'reseller_status', 'approved_at']);
        });
        Schema::dropIfExists('reseller_levels');
    }
};
