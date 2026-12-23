<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResourceRequest;
use App\Models\Resource;
use App\Models\ResourceGroup;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ResourceController extends Controller
{
    public function create(ResourceGroup $resourceGroup): View
    {
        return view('admin.resources.form', [
            'resource' => new Resource(['resource_group_id' => $resourceGroup->id, 'is_active' => true]),
            'groups'   => $this->groups(),
        ]);
    }

    public function store(ResourceRequest $request, ResourceGroup $resourceGroup): RedirectResponse
    {
        $resource = new Resource([
            'resource_group_id' => $resourceGroup->id,
            'title'             => $request->validated('title'),
            'description'       => $request->validated('description') ?? '',
            'is_active'         => $request->boolean('is_active'),
            'url'               => $this->storeUpload($request->file('file')) ?? $request->validated('url'),
        ]);
        $resource->sort_order = $resource->nextSortOrder();
        $resource->save();

        return redirect()->route('admin.resource-groups.index')->with('success', "Resource “{$resource->title}” added.");
    }

    public function edit(Resource $resource): View
    {
        return view('admin.resources.form', ['resource' => $resource, 'groups' => $this->groups()]);
    }

    public function update(ResourceRequest $request, Resource $resource): RedirectResponse
    {
        $resource->fill([
            'title'       => $request->validated('title'),
            'description' => $request->validated('description') ?? '',
            'is_active'   => $request->boolean('is_active'),
        ]);

        $newUrl = $this->storeUpload($request->file('file')) ?? $request->validated('url');

        if ($newUrl !== null) {
            $this->deleteStoredFile($resource);
            $resource->url = $newUrl;
        }

        if ($resource->resource_group_id !== (int) $request->validated('resource_group_id')) {
            $resource->resourceGroup()->associate((int) $request->validated('resource_group_id'));
            $resource->sort_order = $resource->nextSortOrder();
        }

        $resource->save();

        return redirect()->route('admin.resource-groups.index')->with('success', "Resource “{$resource->title}” updated.");
    }

    public function move(Resource $resource, string $direction): RedirectResponse
    {
        $resource->move($direction);

        return redirect()->route('admin.resource-groups.index');
    }

    /**
     * The model's `deleted` hook removes an uploaded file along with its record.
     */
    public function destroy(Resource $resource): RedirectResponse
    {
        $resource->delete();

        return redirect()->route('admin.resource-groups.index')->with('success', "Resource “{$resource->title}” deleted.");
    }

    /**
     * Keep the upload under a random token and record it as `file://<token>/<original name>`.
     */
    private function storeUpload(?UploadedFile $file): ?string
    {
        if ($file === null) {
            return null;
        }

        $token = Str::random(32);
        $file->storeAs('resources', $token, 'local');

        return 'file://' . $token . '/' . basename($file->getClientOriginalName());
    }

    private function deleteStoredFile(Resource $resource): void
    {
        if ($resource->isFile()) {
            Storage::disk('local')->delete($resource->filePath());
        }
    }

    /**
     * @return array<int, string>
     */
    private function groups(): array
    {
        return ResourceGroup::query()->ordered()->pluck('name', 'id')->all();
    }
}
