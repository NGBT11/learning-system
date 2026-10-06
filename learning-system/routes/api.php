<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ContractController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProgramController;
use App\Http\Controllers\Api\GroupController;

// Маршруты БЕЗ аутентификации (публичные)
Route::post('/login', [AuthController::class, 'login']);

// Маршрут для получения данных текущего авторизованного пользователя
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Группа маршрутов, защищённых аутентификацией Sanctum
Route::middleware('auth:sanctum')->group(function () {
    
    // Организации
    // Маршрут экспорта объявлен ДО apiResource, иначе «export» попадёт в show()
    Route::get('organizations/export', [OrganizationController::class, 'export']);
    Route::apiResource('organizations', OrganizationController::class);
    
    // Сотрудники
    // Внимание: маршрут экспорта объявлен ДО apiResource, иначе «export»
    // будет воспринят как идентификатор сотрудника в show()
    Route::get('employees/export', [EmployeeController::class, 'export']);
    Route::apiResource('employees', EmployeeController::class);
    
    // Уведомления
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::get('notifications/export', [NotificationController::class, 'export']);
    
    // Договоры
    Route::post('contracts/generate', [ContractController::class, 'generate']);
    Route::get('groups/{group}/contracts', [ContractController::class, 'index']);
	// Программы
	Route::apiResource('programs', ProgramController::class);
	Route::apiResource('groups', GroupController::class);
	Route::post('groups/{group}/enroll', [GroupController::class, 'enroll']);
	Route::delete('groups/{group}/unenroll/{record}', [GroupController::class, 'unenroll']);
    
    // Выход из системы (logout)
    Route::post('/logout', [AuthController::class, 'logout']);
    
});