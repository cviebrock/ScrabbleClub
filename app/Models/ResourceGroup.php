<?php

namespace App\Models;

use App\Models\Concerns\HasSortOrder;
use Database\Factories\ResourceGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'sort_order', 'is_private'])]
class ResourceGroup extends Model
{
    /** @use HasFactory<ResourceGroupFactory> */
    use HasFactory, HasSortOrder;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_private' => 'boolean',
        ];
    }

    /**
     * @return HasMany<\App\Models\Resource, $this>
     */
    public function resources(): HasMany
    {
        return $this->hasMany(Resource::class)->orderBy('sort_order');
    }

    /**
     * @param  Builder<ResourceGroup>  $query
     */
    #[Scope]
    protected function public(Builder $query): void
    {
        $query->where('is_private', false);
    }

    /**
     * @param  Builder<ResourceGroup>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order');
    }
}
