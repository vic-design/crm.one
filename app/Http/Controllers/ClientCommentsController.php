<?php

namespace App\Http\Controllers;

use App\Http\Requests\Clients\CommentStoreRequest;
use App\Models\Client;
use App\Models\ClientComment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ClientCommentsController extends Controller
{
    /**
     * @param \App\Http\Requests\Clients\CommentStoreRequest $request
     * @param \App\Models\Client $client
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(CommentStoreRequest $request, Client $client): RedirectResponse
    {
        $client->comments()->create([
            'user_id' => $request->user()->id,
            'parent_id' => $request->validated()['parent_id'] ?? null,
            'body' => $request->validated()['body'],
        ]);

        return back();
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\ClientComment $comment
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Request $request, ClientComment $comment): RedirectResponse
    {
        $user = $request->user();
        $this->authorize('view', $comment->client);
        abort_unless($user->hasRole('admin') || $comment->user_id === $user->id, 403);
        $comment->delete();

        return back();
    }
}
