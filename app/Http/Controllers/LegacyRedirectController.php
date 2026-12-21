<?php

namespace App\Http\Controllers;

use App\Models\Resource;
use Illuminate\Http\RedirectResponse;

/**
 * Permanent redirects from addresses used by the old Laravel 3 site.
 */
class LegacyRedirectController extends Controller
{
    public function download(Resource $resource): RedirectResponse
    {
        return redirect()->route('resources.download', $resource, 301);
    }
}
