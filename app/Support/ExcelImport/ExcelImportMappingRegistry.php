<?php

namespace App\Support\ExcelImport;

use InvalidArgumentException;

/**
 * Registry of Excel import mapping profiles. Add a module by registering a profile.
 */
class ExcelImportMappingRegistry
{
    public const MODULE_SIM_INVOICES = 'sim_invoices';

    public const MODULE_ATTENDANCE_EMPLOYEE = 'attendance_employee';

    public const MODULE_ATTENDANCE_RIDER = 'attendance_rider';

    public const MODULE_RIDER_SALARY_PAYMENTS = 'rider_salary_payments';

    /** @var array<string, ExcelImportModuleProfile>|null */
    private static ?array $profiles = null;

    /**
     * @return array<string, ExcelImportModuleProfile>
     */
    public static function all(): array
    {
        return self::$profiles ??= self::boot();
    }

    public static function get(string $moduleKey): ExcelImportModuleProfile
    {
        $profiles = self::all();
        if (! isset($profiles[$moduleKey])) {
            throw new InvalidArgumentException("Unknown Excel import mapping module [{$moduleKey}].");
        }

        return $profiles[$moduleKey];
    }

    public static function has(string $moduleKey): bool
    {
        return isset(self::all()[$moduleKey]);
    }

    /**
     * @return array<string, ExcelImportModuleProfile>
     */
    private static function boot(): array
    {
        $attendanceFields = [
            ['key' => 'name', 'label' => 'Name', 'required' => true],
            ['key' => 'date', 'label' => 'Date', 'required' => true],
            ['key' => 'status', 'label' => 'Status', 'required' => false],
            ['key' => 'check_in', 'label' => 'Check In', 'required' => false],
            ['key' => 'check_out', 'label' => 'Check Out', 'required' => false],
        ];

        $profiles = [
            self::MODULE_SIM_INVOICES => new ExcelImportModuleProfile(
                key: self::MODULE_SIM_INVOICES,
                label: 'SIM Invoice Import',
                fields: [
                    ['key' => 'sim_number', 'label' => 'SIM Number', 'required' => true],
                ],
                scope: [
                    'type' => 'sim_company',
                    'label' => 'SIM Company',
                ],
                dynamic: [
                    'enabled' => true,
                    'label' => 'Charge Columns',
                    'source' => 'sim_items',
                ],
                importType: 'default',
                defaultHeaderRowsToSkip: 1,
                permission: 'sims_invoices_view',
                maxColumnIndex: 60,
            ),
            self::MODULE_ATTENDANCE_EMPLOYEE => new ExcelImportModuleProfile(
                key: self::MODULE_ATTENDANCE_EMPLOYEE,
                label: 'Employee Attendance Import',
                fields: $attendanceFields,
                scope: null,
                dynamic: null,
                importType: 'default',
                defaultHeaderRowsToSkip: 1,
                permission: 'employees_attendance_view',
                maxColumnIndex: 40,
            ),
            self::MODULE_ATTENDANCE_RIDER => new ExcelImportModuleProfile(
                key: self::MODULE_ATTENDANCE_RIDER,
                label: 'Rider Attendance Import',
                fields: $attendanceFields,
                scope: [
                    'type' => 'customer',
                    'label' => 'Project',
                ],
                dynamic: null,
                importType: 'default',
                defaultHeaderRowsToSkip: 1,
                permission: 'riders_attendance_view',
                maxColumnIndex: 40,
            ),
            self::MODULE_RIDER_SALARY_PAYMENTS => new ExcelImportModuleProfile(
                key: self::MODULE_RIDER_SALARY_PAYMENTS,
                label: 'Rider Payment Import',
                fields: self::salaryPaymentFields(),
                scope: [
                    'type' => 'voucher_type',
                    'label' => 'Voucher',
                ],
                dynamic: null,
                importType: 'default',
                defaultHeaderRowsToSkip: 1,
                permission: 'riders_invoices_view',
                maxColumnIndex: 60,
            ),
        ];

        return $profiles;
    }

    /**
     * @return list<array{key:string,label:string,required:bool}>
     */
    public static function salaryPaymentFields(): array
    {
        return [
            ['key' => 'invoice_number', 'label' => 'Invoice Number', 'required' => true],
            ['key' => 'account_code', 'label' => 'Paying Account Code', 'required' => true],
            ['key' => 'amount', 'label' => 'Amount', 'required' => true],
            ['key' => 'payment_date', 'label' => 'Payment Date', 'required' => true],
            ['key' => 'description', 'label' => 'Narration / Description', 'required' => true],
            ['key' => 'rider_id', 'label' => 'Rider ID (optional)', 'required' => false],
            ['key' => 'billing_month', 'label' => 'Billing Month (optional)', 'required' => false],
        ];
    }

    /**
     * Column fields for COD, penalty, and the other rider vouchers.
     *
     * @return list<array{key:string,label:string,required:bool}>
     */
    public static function riderVoucherFields(): array
    {
        return [
            ['key' => 'rider_id', 'label' => 'Rider ID', 'required' => true],
            ['key' => 'billing_month', 'label' => 'Billing Month', 'required' => false],
            ['key' => 'trans_date', 'label' => 'Date', 'required' => true],
            ['key' => 'amount', 'label' => 'Amount', 'required' => true],
            ['key' => 'voucher_type', 'label' => 'Voucher Type', 'required' => false],
            ['key' => 'description', 'label' => 'Narration / Description', 'required' => false],
            ['key' => 'account_code', 'label' => 'Account Code', 'required' => true],
        ];
    }

    /**
     * @return list<array{key:string,label:string,required:bool}>
     */
    public static function fieldsForSalaryVoucher(?string $voucherCode): array
    {
        if ($voucherCode === null || \App\Support\RiderPaymentImportCatalog::isSalaryPayment($voucherCode)) {
            return self::salaryPaymentFields();
        }

        return self::riderVoucherFields();
    }
}
