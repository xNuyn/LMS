<?php

namespace Modules\Core\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Core\Models\Company;
use Modules\Core\Support\CompanyContext;

trait BelongsToCompany
{
    /**
     * Get the company that owns the model.
     *
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Scope the query to a specific company.
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    public function scopeForCompany(Builder $query, string $companyId): Builder
    {
        return $query->where($this->qualifyColumn('company_id'), $companyId);
    }

    /**
     * Scope the query to the current request company.
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    public function scopeForCurrentCompany(Builder $query): Builder
    {
        $companyId = app(CompanyContext::class)->id();

        if ($companyId === null) {
            return $query->where($this->qualifyColumn('company_id'), '');
        }

        return $query->where($this->qualifyColumn('company_id'), $companyId);
    }
}
