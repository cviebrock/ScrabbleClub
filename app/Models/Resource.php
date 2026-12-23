<?php

namespace App\Models;

use App\Models\Concerns\HasSortOrder;
use Database\Factories\ResourceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A link or an uploaded file. Uploads are recorded as `file://<token>/<original name>` in
 * `url`, with the file itself stored as `resources/<token>` on the private disk.
 */
#[Fillable(['resource_group_id', 'title', 'description', 'url', 'sort_order', 'is_active'])]
class Resource extends Model
{
    /** @use HasFactory<ResourceFactory> */
    use HasFactory, HasSortOrder;

    private const string FILE_PREFIX = 'file://';

    protected static function booted(): void
    {
        static::deleted(function (Resource $resource): void {
            if ($resource->isFile()) {
                Storage::disk('local')->delete($resource->filePath());
            }
        });
    }

    /**
     * Resources are ordered within their group.
     *
     * @return Builder<static>
     */
    protected function sortSiblings(): Builder
    {
        return static::query()->where('resource_group_id', $this->resource_group_id);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active'  => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<ResourceGroup, $this>
     */
    public function resourceGroup(): BelongsTo
    {
        return $this->belongsTo(ResourceGroup::class);
    }

    /**
     * @param  Builder<\App\Models\Resource>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function isFile(): bool
    {
        return str_starts_with($this->url, self::FILE_PREFIX);
    }

    /**
     * The path of the stored upload on the local disk.
     */
    public function filePath(): string
    {
        return 'resources/' . $this->fileToken();
    }

    /**
     * The original file name, shown to people downloading the file.
     */
    public function fileName(): string
    {
        return (string) str($this->url)->after(self::FILE_PREFIX)->after('/');
    }

    /**
     * The secret address of an uploaded file (`/download/{id}/{token}/{name}`), which can be shared or used in an `<img>`; or a link's own URL.
     */
    public function address(): string
    {
        return $this->isFile()
            ? route('resources.file', [$this, $this->fileToken(), $this->fileName()])
            : $this->url;
    }

    public function fileToken(): string
    {
        return (string) str($this->url)->after(self::FILE_PREFIX)->before('/');
    }
}
