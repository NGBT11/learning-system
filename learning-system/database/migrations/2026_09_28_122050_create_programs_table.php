<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('cost', 15, 2); // Точные деньги для PostgreSQL
            $table->enum('education_requirement', ['none', 'secondary_special', 'higher'])->nullable();
            
            $table->enum('retraining_period_type', ['none', '1_year', '3_years', '5_years', 'custom']);
            $table->integer('retraining_period_months')->nullable();
            
            $table->string('duration')->nullable();
            $table->enum('status', ['active', 'archive'])->default('active');
            $table->integer('notification_advance_days')->default(60);
            
            // Аудит
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void {
        Schema::dropIfExists('programs');
    }
};