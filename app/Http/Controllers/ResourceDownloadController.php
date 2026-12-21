<?php

namespace App\Http\Controllers;

use App\Models\Resource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResourceDownloadController extends Controller
{
    /**
     * Files in private groups need a login; guests are sent to the login page and brought back.
     */
    public function __invoke(Resource $resource): StreamedResponse|RedirectResponse
    {
        abort_unless($resource->is_active && $resource->isFile(), 404);

        if ($resource->resourceGroup->is_private && auth()->guest()) {
            return redirect()->guest(route('login'));
        }

        $disk = Storage::disk('local');

        abort_unless($disk->exists($resource->filePath()), 404);

        return $disk->download($resource->filePath(), $resource->fileName());
    }
}
