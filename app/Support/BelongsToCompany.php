<?php

namespace App\Support;

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Multi-tenant isolation.
 *
 * A model using this trait is automatically:
 *   1. Scoped — every query is filtered by the authenticated user's
 *      company_id, so it is structurally impossible to read another
 *      workspace's documents.
 *   2. Stamped — company_id is auto-filled on create.
 *
 * The scope only applies when a user is authenticated. Queued jobs run with
 * no auth context, so they call withoutCompanyScope() and filter by
 * company_id explicitly.
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $builder): void {
            if (Auth::check()) {
                $builder->where(
                    $builder->getModel()->getTable().'.company_id',
                    Auth::user()->company_id,
                );
            }
        });

        static::creating(function ($model): void {
            if (empty($model->company_id) && Auth::check()) {
                $model->company_id = Auth::user()->company_id;
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function scopeWithoutCompanyScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope('company');
    }
}
