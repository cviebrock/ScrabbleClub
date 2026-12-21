<?php

namespace App\Http\Controllers;

use App\Models\Resource;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResourceDownloadController extends Controller
{
    /**
     * Anyone with the address can download an active file, including files in private groups
     * (a private group is only hidden from the resources page).
     */
    public function __invoke(Resource $resource): StreamedResponse
    {
        abort_unless($resource->is_active && $resource->isFile(), 404);

        $disk = Storage::disk('local');

        abort_unless($disk->exists($resource->filePath()), 404);

        return $disk->download($resource->filePath(), $resource->fileName());
    }
}
