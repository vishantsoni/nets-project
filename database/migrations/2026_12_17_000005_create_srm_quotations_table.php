<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('srm_quotations', function (Blueprint $table) {
            $table->id();
            $table->string('quote_no')->unique();
            $table->foreignId('client_id')->constrained('srm_clients')->onDelete('cascade');
            $table->date('quote_date');
            $table->date('valid_until');
            $table->text('item_description');
            $table->unsignedInteger('qty');
            $table->decimal('rate', 12, 2);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->text('notes')->nullable();
            $table->enum('status', ['Sent', 'Approved', 'Rejected'])->default('Sent');
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->softDeletes();
            $table->timestamps();

            $table->index('client_id');
            $table->index('status');
            $table->index('quote_date');
            $table->index('created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('srm_quotations');
    }
};