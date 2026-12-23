<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('srm_followups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('srm_clients')->onDelete('cascade');
            $table->foreignId('assigned_user_id')->constrained('users')->onDelete('cascade');
            $table->date('due_date');
            $table->string('task');
            $table->string('source')->nullable();
            $table->enum('status', ['Pending', 'Completed'])->default('Pending');
            $table->softDeletes();
            $table->timestamps();

            $table->index('client_id');
            $table->index('assigned_user_id');
            $table->index('due_date');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('srm_followups');
    }
};