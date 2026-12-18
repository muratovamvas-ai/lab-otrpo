<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MessierObjectRequest;
use App\Http\Resources\MessierObjectResource;
use App\Models\MessierObject;
use App\Services\ImageResizer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * REST API основной сущности (объекты каталога).
 * Доступ — по OAuth2-токену Laravel Passport (middleware auth:api).
 */
class MessierObjectController extends Controller
{
    public function __construct(private ImageResizer $images)
    {
    }

    /** GET /api/objects — список (по 15 на странице; ?per_page=, ?user_id=, ?page=). */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $objects = MessierObject::with('user')
            ->withCount('comments')
            ->when($request->filled('user_id'), fn ($query) => $query->where('user_id', $request->integer('user_id')))
            ->orderBy('id')
            ->paginate($perPage);

        return MessierObjectResource::collection($objects);
    }

    /** GET /api/objects/{id} — один объект. */
    public function show(MessierObject $object): MessierObjectResource
    {
        $object->load('user')->loadCount('comments');

        return new MessierObjectResource($object);
    }

    /** POST /api/objects — добавить объект (автор — владелец токена). */
    public function store(MessierObjectRequest $request): MessierObjectResource
    {
        $data = $request->validated();
        unset($data['image']);

        if ($request->hasFile('image')) {
            $data['image_path'] = $this->images->storeUploaded($request->file('image'));
        }

        $data['user_id'] = $request->user()->id;

        $object = MessierObject::create($data);

        // ответ 201 Created формируется автоматически
        return new MessierObjectResource($object->load('user')->loadCount('comments'));
    }

    /** PUT/PATCH /api/objects/{id} — обновить объект (автор или администратор). */
    public function update(MessierObjectRequest $request, MessierObject $object): MessierObjectResource
    {
        Gate::authorize('update-object', $object);

        $data = $request->validated();
        unset($data['image']);

        if ($request->hasFile('image')) {
            $this->images->delete($object->image_path);
            $data['image_path'] = $this->images->storeUploaded($request->file('image'));
        }

        $object->update($data);

        return new MessierObjectResource($object->load('user')->loadCount('comments'));
    }
}
