<?php

namespace App\Providers;

use App\Models\TrainingRecord;
use App\Observers\TrainingRecordObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Регистрируем Observer для автоматического расчета дат
        TrainingRecord::observe(TrainingRecordObserver::class);
    }
}