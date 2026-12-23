<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('srm_clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('type', ['PU College', 'Degree College', 'Engineering College', 'School', 'NEET Coaching', 'JEE Coaching', 'Other'])->default('Other');
            $table->string('city');
            $table->string('town_area')->nullable();
            $table->text('address')->nullable();
            $table->string('principal_director')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('mobile')->nullable();
            $table->string('email')->nullable();
            $table->unsignedInteger('student_strength')->nullable();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('coordinator_id')->nullable()->constrained('users')->onDelete('set null');
            $table->text('products_interest')->nullable();
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['name', 'city'], 'srm_clients_name_city_unique');
            $table->index('city');
            $table->index('type');
            $table->index('assigned_user_id');
            $table->index('coordinator_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('srm_clients');
    }
};