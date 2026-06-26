<?php

namespace Modules\Core\Services\Sample;

use Modules\Core\Models\Company;
use Modules\Core\Models\SampleItem;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;

class SampleItemMutationService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, ?User $actor): SampleItem
    {
        return SampleItem::query()->create([
            ...$attributes,
            'company_id' => $this->currentCompany()->id,
            'created_by_id' => $actor instanceof User ? $actor->id : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(SampleItem $sampleItem, array $attributes): SampleItem
    {
        $this->ensureSameCompany($sampleItem);
        $sampleItem->update($attributes);

        return $sampleItem;
    }

    public function delete(SampleItem $sampleItem): void
    {
        $this->ensureSameCompany($sampleItem);
        $sampleItem->delete();
    }

    private function currentCompany(): Company
    {
        $company = $this->companyContext->company();

        abort_unless($company instanceof Company, 403);

        return $company;
    }

    private function ensureSameCompany(SampleItem $sampleItem): void
    {
        abort_unless($sampleItem->company_id === $this->companyContext->id(), 404);
    }
}
