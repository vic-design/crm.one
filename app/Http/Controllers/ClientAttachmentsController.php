<?php

namespace App\Http\Controllers;

use App\Http\Requests\Clients\AttachmentStoreRequest;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ClientAttachmentsController extends Controller
{
    /**
     * @param \App\Http\Requests\Clients\AttachmentStoreRequest $request
     * @param \App\Models\Client $client
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(AttachmentStoreRequest $request, Client $client): RedirectResponse
    {
        foreach ($request->file('files') as $file) {
            $client->addMedia($file)->toMediaCollection('attachments');
        }
        return back();
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param \Spatie\MediaLibrary\MediaCollections\Models\Media $media
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Request $request, Media $media): RedirectResponse
    {
        $client = $media->model;
        $this->authorize('view', $client);
        abort_unless($request->user()->hasRole('admin') || $client->isManagedBy($request->user()), 403);
        $media->delete();
        return back();
    }
}
