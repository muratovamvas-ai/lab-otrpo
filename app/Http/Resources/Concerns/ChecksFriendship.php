<?php

namespace App\Http\Resources\Concerns;

use Illuminate\Http\Request;

trait ChecksFriendship
{
    /**
     * Признак «друга»: true, если владелец записи ($ownerId) — друг пользователя,
     * по токену которого выполняется запрос к API.
     */
    protected function isFriendOfCaller(Request $request, ?int $ownerId): bool
    {
        $me = $request->user();

        if (! $me || ! $ownerId || (int) $ownerId === (int) $me->id) {
            return false;
        }

        return in_array((int) $ownerId, $me->friendIds(), true);
    }
}
