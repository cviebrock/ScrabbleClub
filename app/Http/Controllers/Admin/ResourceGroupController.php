<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResourceGroupRequest;
use App\Models\ResourceGroup;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ResourceGroupController extends Controller
{
    /**
     * Every group with its resources, in public display order.
     */
    public function index(): View
    {
        return view('admin.resource-groups.index', [
            'groups' => ResourceGroup::query()->ordered()->with('resources')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.resource-groups.form', ['group' => new ResourceGroup(['is_private' => false])]);
    }

    public function store(ResourceGroupRequest $request): RedirectResponse
    {
        $group = new ResourceGroup($request->validated());
        $group->sort_order = $group->nextSortOrder();
        $group->save();

        return redirect()->route('admin.resource-groups.index')->with('success', "Group “{$group->name}” added.");
    }

    public function edit(ResourceGroup $resourceGroup): View
    {
        return view('admin.resource-groups.form', ['group' => $resourceGroup]);
    }

    public function update(ResourceGroupRequest $request, ResourceGroup $resourceGroup): RedirectResponse
    {
        $resourceGroup->update($request->validated());

        return redirect()->route('admin.resource-groups.index')->with('success', "Group “{$resourceGroup->name}” updated.");
    }

    public function move(ResourceGroup $resourceGroup, string $direction): RedirectResponse
    {
        $resourceGroup->move($direction);

        return redirect()->route('admin.resource-groups.index');
    }

    /**
     * A group must be emptied first, so that files are never deleted as a side effect.
     */
    public function destroy(ResourceGroup $resourceGroup): RedirectResponse
    {
        if ($resourceGroup->resources()->exists()) {
            return redirect()->route('admin.resource-groups.index')
                ->with('error', "Group “{$resourceGroup->name}” still has resources. Delete or move them first.");
        }

        $resourceGroup->delete();

        return redirect()->route('admin.resource-groups.index')->with('success', "Group “{$resourceGroup->name}” deleted.");
    }
}
