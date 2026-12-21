<?php

namespace App\Http\Controllers;

use App\Models\ResourceGroup;
use Illuminate\Contracts\View\View;

class ResourceController extends Controller
{
    /**
     * Private groups are listed for logged-in administrators only.
     */
    public function index(): View
    {
        $groups = ResourceGroup::query()
            ->when(auth()->guest(), fn ($query) => $query->public())
            ->ordered()
            ->with(['resources' => fn ($query) => $query->active()])
            ->get();

        return view('resources.index', ['groups' => $groups]);
    }
}
