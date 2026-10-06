<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('training_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            
            $table->enum('status', ['enrolled', 'studying', 'completed', 'expelled'])->default('enrolled');
            $table->date('completion_date')->nullable();
            
            // Ключевое поле для уведомлений! Индексируем для быстрых выборок.
            $table->date('next_training_date')->nullable()->index(); 
            
            $table->string('certificate_number')->nullable();
            $table->text('note')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Сотрудник не может быть зачислен в одну группу дважды
            $table->unique(['employee_id', 'group_id']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('training_records');
    }
};