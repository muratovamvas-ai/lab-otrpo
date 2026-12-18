<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\ChecksFriendship;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Основная сущность: объект каталога Мессье. */
class MessierObjectResource extends JsonResource
{
    use ChecksFriendship;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'constellation' => $this->constellation,
            'name' => $this->name,
            'type' => $this->type,
            'short_description' => $this->short_description,
            'details' => $this->details,
            'catalogued_at' => $this->catalogued_at?->toDateString(),
            'image_url' => $this->image_url,
            'author' => new UserResource($this->whenLoaded('user')),
            // автор объекта — друг пользователя, по токену которого сделан запрос
            'is_friend' => $this->isFriendOfCaller($request, $this->user_id),
            'comments_count' => $this->whenCounted('comments'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
