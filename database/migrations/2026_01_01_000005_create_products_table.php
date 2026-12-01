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
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('code')->nullable(); // e.g. PROD-1001
            $table->string('barcode')->nullable()->index();
            $table->decimal('cost_price', 10, 2)->default(0); // কেনা দাম
            $table->decimal('selling_price', 10, 2)->default(0); // বিক্রি দাম
            $table->decimal('stock_quantity', 10, 2)->default(0);
            $table->decimal('alert_quantity', 10, 2)->default(5); // লো-স্টক লিমিট
            $table->string('unit')->default('পিস'); // পিস, কেজি, লিটার, প্যাকেট
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
