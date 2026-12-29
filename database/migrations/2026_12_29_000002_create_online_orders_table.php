<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('online_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
            $table->string('order_number', 50);
            $table->string('customer_name', 120);
            $table->string('customer_phone', 25);
            $table->string('address', 300);
            $table->string('city', 100);
            $table->string('pincode', 16);
            $table->string('payment_method', 30)->default('cod');
            $table->json('items');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('savings', 12, 2)->default(0);
            $table->string('status', 30)->default('pending'); // pending, approved, completed, cancelled
            $table->text('admin_notes')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'order_number']);
            $table->index(['tenant_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_orders');
    }
};
