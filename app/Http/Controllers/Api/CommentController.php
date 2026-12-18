<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\MessierObject;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * REST API вспомогательной сущности (комментарии).
 * В каждом комментарии возвращаются данные его автора и объекта, к которому он относится.
 */
class CommentController extends Controller
{
    /** GET /api/comments — список (?object_id=, ?user_id=, ?per_page=, ?page=). */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $comments = Comment::with(['user', 'messierObject.user'])
            ->when($request->filled('object_id'), fn ($query) => $query->where('messier_object_id', $request->integer('object_id')))
            ->when($request->filled('user_id'), fn ($query) => $query->where('user_id', $request->integer('user_id')))
            ->orderBy('id')
            ->paginate($perPage);

        return CommentResource::collection($comments);
    }

    /** GET /api/objects/{id}/comments — комментарии к одному объекту. */
    public function forObject(Request $request, MessierObject $object): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $comments = $object->comments()
            ->with(['user', 'messierObject.user'])
            ->orderBy('id')
            ->paginate($perPage);

        return CommentResource::collection($comments);
    }

    /** GET /api/comments/{id} — один комментарий. */
    public function show(Comment $comment): CommentResource
    {
        $comment->load(['user', 'messierObject.user']);

        return new CommentResource($comment);
    }

    /** POST /api/comments — добавить комментарий к своему или чужому объекту. */
    public function store(Request $request): CommentResource
    {
        $data = $request->validate([
            'messier_object_id' => [
                'required', 'integer',
                // объект должен существовать и не быть удалённым
                Rule::exists('messier_objects', 'id')->whereNull('deleted_at'),
            ],
            'body' => ['required', 'string', 'min:2', 'max:1000'],
        ]);

        $comment = Comment::create([
            'messier_object_id' => $data['messier_object_id'],
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        return new CommentResource($comment->load(['user', 'messierObject.user']));
    }

    /** PUT/PATCH /api/comments/{id} — изменить текст комментария (автор или администратор). */
    public function update(Request $request, Comment $comment): CommentResource
    {
        Gate::authorize('update-comment', $comment);

        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:1000'],
        ]);

        $comment->update(['body' => $data['body']]);

        return new CommentResource($comment->load(['user', 'messierObject.user']));
    }
}
