<?php

use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\MessierObjectController;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 | REST API. Адреса начинаются с /api (префикс задаётся в bootstrap/app.php).
 | Все маршруты требуют OAuth2-токен Laravel Passport:
 |   Authorization: Bearer <токен из профиля на сайте>
 | Имена маршрутов начинаются с «api.», чтобы не пересекаться с именами web-маршрутов.
 */
Route::middleware('auth:api')->name('api.')->group(function () {

    // Кто я (владелец токена)
    Route::get('user', fn (Request $request) => new UserResource($request->user()))->name('user');

    // Основная сущность: GET /api/objects, GET /api/objects/{object}, POST /api/objects, PUT /api/objects/{object}
    Route::apiResource('objects', MessierObjectController::class)
        ->only(['index', 'show', 'store', 'update'])
        ->parameters(['objects' => 'object']);

    // Комментарии к конкретному объекту
    Route::get('objects/{object}/comments', [CommentController::class, 'forObject'])->name('objects.comments');

    // Вспомогательная сущность: GET /api/comments, GET /api/comments/{comment}, POST /api/comments, PUT /api/comments/{comment}
    Route::apiResource('comments', CommentController::class)
        ->only(['index', 'show', 'store', 'update']);
});
