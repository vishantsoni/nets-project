<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('srm_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('srm_clients')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->date('visit_date');
            $table->enum('kind', ['Field Visit', 'Telephonic Call', 'WhatsApp', 'Email']);
            $table->enum('outcome', ['Connected', 'Interested', 'Quotation Requested', 'Order Confirmed', 'Not Interested', 'No Response']);
            $table->date('next_follow_up_date')->nullable();
            $table->text('next_follow_up_note')->nullable();
            $table->text('discussion_notes')->nullable();
            $table->timestamps();

            $table->index('client_id');
            $table->index('user_id');
            $table->index('visit_date');
            $table->index('kind');
            $table->index('outcome');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('srm_visits');
    }
};