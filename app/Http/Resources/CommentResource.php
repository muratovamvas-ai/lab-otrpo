<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\ChecksFriendship;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Вспомогательная сущность: комментарий. В вывод добавляются данные основной сущности (объекта). */
class CommentResource extends JsonResource
{
    use ChecksFriendship;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'messier_object_id' => $this->messier_object_id,
            'author' => new UserResource($this->whenLoaded('user')),
            // автор комментария — друг пользователя, по токену которого сделан запрос
            'is_friend' => $this->isFriendOfCaller($request, $this->user_id),
            // данные основной сущности (объекта каталога)
            'object' => new MessierObjectResource($this->whenLoaded('messierObject')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
