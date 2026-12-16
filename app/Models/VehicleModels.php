<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class VehicleModels extends BaseModel
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'company_id',
        'name',
        'vehicle_type',
        'status',
    ];

    /**
     * Shared catalog rows (company_id NULL) are visible alongside the current company.
     * Do not change BelongsToCompany defaults — this is table-local only.
     */
    protected function applyCompanyScopeConstraint(Builder $builder, int $companyId): void
    {
        $column = $builder->getModel()->qualifyColumn('company_id');
        $builder->where(function (Builder $q) use ($column, $companyId): void {
            $q->where($column, $companyId)->orWhereNull($column);
        });
    }

    public function isShared(): bool
    {
        return $this->company_id === null || $this->company_id === '';
    }

    public function isOwnedByCurrentCompany(): bool
    {
        $companyId = \App\Support\CompanyContext::id();

        return $companyId !== null
            && (int) $this->company_id === (int) $companyId;
    }
}
