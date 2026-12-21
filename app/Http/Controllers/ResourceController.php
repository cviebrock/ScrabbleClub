<?php

namespace App\Http\Controllers;

use App\Models\ResourceGroup;
use Illuminate\Contracts\View\View;

class ResourceController extends Controller
{
    /**
     * Private groups are never listed (they hold files that are linked from elsewhere, such as
     * images in news items); only their administration pages show them.
     */
    public function index(): View
    {
        $groups = ResourceGroup::query()
            ->public()
            ->ordered()
            ->with(['resources' => fn ($query) => $query->active()])
            ->get();

        return view('resources.index', ['groups' => $groups]);
    }
}
