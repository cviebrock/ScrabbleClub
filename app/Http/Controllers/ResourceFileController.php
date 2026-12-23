<?php

namespace App\Http\Controllers;

use App\Models\Resource;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves an uploaded file from its secret address, `/download/{id}/{token}/{name}`, the address the old
 * site used, which news items and the like may have in their content. Only people who know the token can
 * use it, so files in private groups can be linked to.
 */
class ResourceFileController extends Controller
{
    /** Image types that are safe to show in the browser. Anything else is sent as a download. */
    private const array DISPLAYABLE = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    public function __invoke(Resource $resource, string $token, string $name): StreamedResponse
    {
        abort_unless(
            $resource->is_active && $resource->isFile()
                && hash_equals($resource->fileToken(), $token)
                && $resource->fileName() === $name,
            404,
        );

        $disk = Storage::disk('local');

        abort_unless($disk->exists($resource->filePath()), 404);

        $headers = ['X-Content-Type-Options' => 'nosniff'];
        $mimeType = $disk->mimeType($resource->filePath());

        if (in_array($mimeType, self::DISPLAYABLE, true)) {
            return $disk->response($resource->filePath(), $resource->fileName(), [...$headers, 'Content-Type' => $mimeType]);
        }

        return $disk->download($resource->filePath(), $resource->fileName(), $headers);
    }
}
