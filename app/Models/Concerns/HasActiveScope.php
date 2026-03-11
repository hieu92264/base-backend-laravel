<?php

namespace App\Models\Concerns;

use App\Models\Scopes\ActiveScope;
use Illuminate\Database\Eloquent\Builder;

trait HasActiveScope
{
    protected static function bootHasActiveScope(): void
    {
        static::addGlobalScope(new ActiveScope());
    }

    public function scopeWithInactive(Builder $query): Builder
    {
        return $query->withoutGlobalScope(ActiveScope::class);
    }

    public function scopeOnlyInactive(Builder $query): Builder
    {
        return $query->withoutGlobalScope(ActiveScope::class)
            ->where($this->qualifyColumn('is_active'), 'N');
    }
}
