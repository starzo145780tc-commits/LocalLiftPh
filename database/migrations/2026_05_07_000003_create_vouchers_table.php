<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    public function up(): void
    {
        
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('seller_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('code')->unique();
            $table->string('type')->default('fixed'); 
            $table->decimal('value', 10, 2);           
            $table->decimal('minimum_order', 10, 2)->default(0); 
            $table->integer('usage_limit')->nullable(); 
            $table->integer('used_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
 
        
        Schema::create('voucher_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('discount_applied', 10, 2)->default(0);
            $table->timestamps();
 
            $table->unique(['voucher_id', 'user_id']);
        });
    }
 
    public function down(): void
    {
        Schema::dropIfExists('voucher_usages');
        Schema::dropIfExists('vouchers');
    }
};