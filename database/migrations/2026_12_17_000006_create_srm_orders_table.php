<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('srm_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no')->unique();
            $table->foreignId('quotation_id')->nullable()->constrained('srm_quotations')->onDelete('set null');
            $table->foreignId('client_id')->constrained('srm_clients')->onDelete('cascade');
            $table->date('order_date');
            $table->text('item_description');
            $table->unsignedInteger('qty');
            $table->decimal('rate', 12, 2);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->date('delivery_due')->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['Confirmed', 'Partially Paid', 'Paid'])->default('Confirmed');
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->softDeletes();
            $table->timestamps();

            $table->index('quotation_id');
            $table->index('client_id');
            $table->index('status');
            $table->index('order_date');
            $table->index('created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('srm_orders');
    }
};