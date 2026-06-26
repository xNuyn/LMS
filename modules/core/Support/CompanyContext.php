<?php

namespace Modules\Core\Support;

use LogicException;
use Modules\Core\Models\Company;

class CompanyContext
{
    private ?Company $company = null;

    public function set(?Company $company): void
    {
        $this->company = $company;
    }

    public function company(): ?Company
    {
        return $this->company;
    }

    public function id(): ?string
    {
        return $this->company?->id;
    }

    public function has(): bool
    {
        return $this->company !== null;
    }

    public function require(): Company
    {
        if ($this->company === null) {
            throw new LogicException('Company context is not available for this request.');
        }

        return $this->company;
    }
}
