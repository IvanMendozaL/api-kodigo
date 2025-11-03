<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Stats\UserStatsController;
use App\Http\Controllers\User\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// * RUTAS PUBLICAS
Route::middleware('throttle:api')->group(function () {

    // * RUTAS PARA EL LOGIN
    Route::post('/login', [AuthController::class, 'login']);
});

// ! Rutas Protegidas
Route::middleware('auth:sanctum')->group(function () {

    // ? RUTA PARA EL LOGOUT
    Route::post('/logout', [AuthController::class, 'logout']);

    // ? RUTAS PARA LOS USUARIOS
    Route::apiResource('/usuarios', UserController::class);

    // ? Rutas para las estadisticas de usuarios
    Route::get('/stats/users/created-by-date-range', [UserStatsController::class, 'getCreatedUserByDateRange']);
});