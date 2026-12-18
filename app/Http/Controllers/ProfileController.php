<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Профиль пользователя: данные для OAuth2-аутентификации в REST API (Laravel Passport).
 * Пользователь входит через сайт и здесь создаёт токены для Postman и других клиентов.
 */
class ProfileController extends Controller
{
    /** Страница профиля: данные пользователя, список его токенов, инструкция по API. */
    public function show(Request $request): View
    {
        $tokens = $request->user()
            ->tokens()
            ->where('revoked', false)
            ->orderByDesc('created_at')
            ->get();

        return view('profile.show', [
            'user' => $request->user(),
            'tokens' => $tokens,
            // только что созданный токен показывается один раз (хранится во flash-сессии)
            'newToken' => session('new_token'),
        ]);
    }

    /** Создать персональный токен доступа (Personal Access Token) для текущего пользователя. */
    public function storeToken(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
        ], [
            'name.required' => 'Укажите название токена, например «Postman».',
            'name.max' => 'Название не должно быть длиннее :max символов.',
        ]);

        try {
            $result = $request->user()->createToken($data['name'], ['*']);
        } catch (Throwable $e) {
            return redirect()->route('profile')->with(
                'error',
                'Не удалось создать токен: '.$e->getMessage().
                ' Если не создан personal access client, выполните: php artisan passport:client --personal'
            );
        }

        return redirect()->route('profile')
            ->with('new_token', $result->accessToken)
            ->with('status', 'Токен создан. Скопируйте его сейчас — повторно он не показывается.');
    }

    /** Отозвать (отключить) токен пользователя. */
    public function destroyToken(Request $request, string $token): RedirectResponse
    {
        // ищем только среди токенов текущего пользователя — чужой отозвать нельзя
        $model = $request->user()->tokens()->whereKey($token)->first();

        if ($model) {
            $model->revoke();
        }

        return redirect()->route('profile')->with('status', 'Токен отозван.');
    }
}
