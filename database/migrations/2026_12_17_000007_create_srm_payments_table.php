<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('srm_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('srm_orders')->onDelete('cascade');
            $table->foreignId('client_id')->constrained('srm_clients')->onDelete('cascade');
            $table->date('payment_date');
            $table->decimal('amount', 12, 2);
            $table->enum('mode', ['UPI', 'Bank Transfer', 'Cash', 'Cheque', 'Other']);
            $table->string('reference_no')->nullable();
            $table->date('next_collection_followup_date')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->softDeletes();
            $table->timestamps();

            $table->index('order_id');
            $table->index('client_id');
            $table->index('payment_date');
            $table->index('mode');
            $table->index('created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('srm_payments');
    }
};