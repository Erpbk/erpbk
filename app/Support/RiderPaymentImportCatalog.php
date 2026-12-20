<?php

namespace App\Support;

use App\Models\VoucherType;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rider vouchers that can be mapped and imported from the salary-payment import screen.
 */
class RiderPaymentImportCatalog
{
    public const SALARY_CODE = 'PAY';

    /** @var list<string> */
    private const FALLBACK_CODES = ['PAY', 'COD', 'PN', 'VC', 'AL', 'INC'];

    /**
     * Vouchers admin can map, Salary Payment first.
     *
     * @return Collection<int, object{id:int,code:string,name:string}>
     */
    public static function mappingVouchers(): Collection
    {
        $types = VoucherType::query()
            ->where('is_active', true)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get(['id', 'code', 'label', 'display_order']);

        $assignedIds = self::assignedRiderVoucherTypeIds();
        if ($assignedIds !== []) {
            $types = $types->whereIn('id', $assignedIds)->values();
        } else {
            $types = $types->whereIn('code', self::FALLBACK_CODES)->values();
        }

        $salary = $types->first(fn ($type) => strtoupper((string) $type->code) === self::SALARY_CODE);
        $rest = $types->reject(fn ($type) => strtoupper((string) $type->code) === self::SALARY_CODE)->values();

        $ordered = collect();
        if ($salary) {
            $ordered->push($salary);
        }
        foreach ($rest as $type) {
            $ordered->push($type);
        }

        return $ordered->map(fn ($type) => (object) [
            'id' => (int) $type->id,
            'code' => strtoupper((string) $type->code),
            'name' => (string) ($type->label ?: $type->code),
        ])->values();
    }

    /**
     * @return Collection<int, object{id:int,code:string,name:string}>
     */
    public static function importableVouchers(): Collection
    {
        return self::mappingVouchers()
            ->filter(fn ($voucher) => self::canImport((string) $voucher->code))
            ->values();
    }

    public static function canImport(string $code): bool
    {
        $code = strtoupper(trim($code));
        if ($code === self::SALARY_CODE) {
            return RiderVoucherPermissions::can('PAY', 'create') || user_can('riders_invoices_create');
        }

        return RiderVoucherPermissions::can(RiderVoucherPermissions::IMPORT_CODE, 'create');
    }

    public static function canOpenImport(): bool
    {
        return self::importableVouchers()->isNotEmpty();
    }

    public static function find(int $voucherTypeId): ?object
    {
        return self::mappingVouchers()->first(fn ($voucher) => (int) $voucher->id === $voucherTypeId);
    }

    public static function codeForId(?int $voucherTypeId): ?string
    {
        if (! $voucherTypeId) {
            return null;
        }

        $voucher = self::find($voucherTypeId);

        return $voucher ? (string) $voucher->code : null;
    }

    public static function isSalaryPayment(?string $code): bool
    {
        return strtoupper(trim((string) $code)) === self::SALARY_CODE;
    }

    /**
     * @return list<int>
     */
    private static function assignedRiderVoucherTypeIds(): array
    {
        if (! Schema::hasTable('voucher_type_module_assignments')) {
            return [];
        }

        $query = DB::table('voucher_type_module_assignments')->where('module_key', 'riders');
        $companyId = CompanyContext::id();
        if ($companyId && Schema::hasColumn('voucher_type_module_assignments', 'company_id')) {
            $query->where(function ($inner) use ($companyId) {
                $inner->where('company_id', $companyId)->orWhereNull('company_id');
            });
        }

        return $query->pluck('voucher_type_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
