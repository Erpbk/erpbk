<?php

namespace App\Services\Voucher;

use App\Models\Company;
use App\Models\VoucherSignatureConfig;
use App\Models\VoucherSignatureSlot;
use App\Services\Company\UserStampSignatureService;
use App\Support\CompanyContext;
use Illuminate\Support\Collection;

class VoucherSignatureResolver
{
    public const MODULE_VOUCHERS = 'Vouchers';

    public const DOC_KIND_VOUCHER = 'v';

    public function __construct(private UserStampSignatureService $stampService) {}

    /**
     * Signature slots for the Vouchers module document only.
     * Uses voucher-type assignment when configured; otherwise Prepared By from the
     * preparer's (or auth user's) company stamp when allowed for Vouchers.
     *
     * @return Collection<int, array{role_label: string, display_name: ?string, designation: ?string, sort_order: int, stamp_url: ?string, signature_url: ?string, user_id: ?int}>
     */
    public function slotsForVoucherModule(string $voucherTypeCode, ?int $companyId = null, ?int $preparedByUserId = null): Collection
    {
        $slots = $this->slotsFor(
            $voucherTypeCode,
            $companyId,
            self::MODULE_VOUCHERS,
            self::DOC_KIND_VOUCHER
        );

        if ($slots->isNotEmpty()) {
            return $slots;
        }

        return $this->defaultVoucherModuleSlots($companyId, $preparedByUserId);
    }

    /**
     * Print layout (header + signature position) for a voucher type.
     *
     * @return array{header: array<string, mixed>, signature_position: string}|null
     */
    public function layoutFor(string $voucherTypeCode, ?int $companyId = null): ?array
    {
        $config = $this->configFor($voucherTypeCode, $companyId);
        if (!$config) {
            return null;
        }

        return [
            // Only emit header overrides when explicitly saved (avoid restyling legacy configs).
            'header' => $config->header_settings !== null
                ? $config->resolvedHeaderSettings()
                : null,
            'signature_position' => $config->resolvedSignaturePosition(),
        ];
    }

    /**
     * Shared company print header for invoices and other module documents
     * that are not tied to one voucher type.
     *
     * @return array{align: string, height: int, logo: int, name: float, det: float, line: bool, on: array<string, int>}
     */
    public function companyHeaderSettings(?int $companyId = null): array
    {
        $companyId = $companyId ?? CompanyContext::id();

        $companyConfig = $this->configFor(VoucherSignatureConfig::COMPANY_HEADER_CODE, $companyId);
        if ($companyConfig && $companyConfig->header_settings !== null) {
            return $companyConfig->resolvedHeaderSettings();
        }

        $query = VoucherSignatureConfig::query()->whereNotNull('header_settings');
        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        $fallback = (clone $query)->where('voucher_type_code', 'JV')->first()
            ?? $query->orderByDesc('updated_at')->orderByDesc('id')->first();

        return $fallback
            ? $fallback->resolvedHeaderSettings()
            : VoucherSignatureConfig::defaultHeaderSettings();
    }

    /**
     * Unpack layout for Blade document bodies.
     *
     * @return array{0: ?array, 1: ?array, 2: string}
     */
    public function layoutPartsFor(string $voucherTypeCode, ?int $companyId = null): array
    {
        $layout = $this->layoutFor($voucherTypeCode, $companyId);

        return [
            $layout,
            is_array($layout['header'] ?? null)
                ? VoucherSignatureConfig::normalizeHeaderSettings($layout['header'])
                : null,
            // Default matches Settings → Voucher Signature Assignment ("Page bottom").
            ($layout['signature_position'] ?? VoucherSignatureConfig::POSITION_BOTTOM) === VoucherSignatureConfig::POSITION_AFTER
                ? VoucherSignatureConfig::POSITION_AFTER
                : VoucherSignatureConfig::POSITION_BOTTOM,
        ];
    }

    /**
     * Layout parts for invoices / module prints that share the company header.
     *
     * @return array{0: null, 1: array, 2: string}
     */
    public function layoutPartsForCompany(?int $companyId = null): array
    {
        return [
            null,
            $this->companyHeaderSettings($companyId),
            VoucherSignatureConfig::POSITION_BOTTOM,
        ];
    }

    /**
     * Active signature slots for a voucher type, or empty when unconfigured.
     *
     * @return Collection<int, array{role_label: string, display_name: ?string, designation: ?string, sort_order: int, stamp_url: ?string, signature_url: ?string, user_id: ?int}>
     */
    public function slotsFor(string $voucherTypeCode, ?int $companyId = null, ?string $module = null, string $docKind = 'v'): Collection
    {
        $code = strtoupper(trim($voucherTypeCode));
        if ($code === '') {
            return collect();
        }

        $companyId = $companyId ?? CompanyContext::id();
        $company = $companyId ? Company::query()->find($companyId) : null;

        $config = $this->configFor($code, $companyId);
        if (!$config || $config->activeSlots->isEmpty()) {
            return collect();
        }

        return $config->activeSlots
            ->sortBy([
                ['sort_order', 'asc'],
                ['id', 'asc'],
            ])
            ->values()
            ->map(fn(VoucherSignatureSlot $slot) => $this->resolveSlot($slot, $company, $module, $docKind))
            ->filter(fn(array $slot) => empty($slot['_blocked']))
            ->map(function (array $slot) {
                unset($slot['_blocked']);

                return $slot;
            })
            ->values();
    }

    protected function configFor(string $voucherTypeCode, ?int $companyId = null): ?VoucherSignatureConfig
    {
        $code = strtoupper(trim($voucherTypeCode));
        if ($code === '') {
            return null;
        }

        $companyId = $companyId ?? CompanyContext::id();

        $query = VoucherSignatureConfig::query()
            ->where('voucher_type_code', $code)
            ->with([
                'activeSlots.department',
                'activeSlots.user',
                'activeSlots.employee',
            ]);

        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        return $query->first();
    }

    /**
     * Stamp/signature assets for the currently logged-in user (if permitted for module/doc kind).
     */
    public function authUserAssets(?string $module = null, string $docKind = 'v'): ?array
    {
        $stamp = $this->stampService->forAuthUser();
        if (! $stamp) {
            return null;
        }
        if ($module && ! $this->stampService->canApply($stamp, $module, $docKind)) {
            return null;
        }

        return $stamp;
    }

    /**
     * Default Prepared / Checked / Authorized slots when no voucher-type assignment exists.
     *
     * @return Collection<int, array{role_label: string, display_name: ?string, designation: ?string, sort_order: int, stamp_url: ?string, signature_url: ?string, user_id: ?int}>
     */
    protected function defaultVoucherModuleSlots(?int $companyId, ?int $preparedByUserId = null): Collection
    {
        $companyId = $companyId ?? CompanyContext::id();
        $company = $companyId ? Company::query()->find($companyId) : null;
        if (! $company) {
            return collect();
        }

        $preparedStamp = null;
        $preparedUserId = $preparedByUserId ? (int) $preparedByUserId : null;
        if ($preparedUserId) {
            $preparedStamp = $this->stampService->forUser($company, $preparedUserId);
            if ($preparedStamp && ! $this->stampService->canApply($preparedStamp, self::MODULE_VOUCHERS, self::DOC_KIND_VOUCHER)) {
                $preparedStamp = null;
            }
        }
        if (! $preparedStamp) {
            $preparedStamp = $this->authUserAssets(self::MODULE_VOUCHERS, self::DOC_KIND_VOUCHER);
            $preparedUserId = $preparedStamp['user_id'] ?? $preparedUserId;
        }
        if (! $preparedStamp) {
            // Creator/auth may not have a stamp — use any company stamp allowed for Vouchers.
            $preparedStamp = $this->firstEligibleStamp(
                $company,
                self::MODULE_VOUCHERS,
                self::DOC_KIND_VOUCHER
            );
            $preparedUserId = $preparedStamp['user_id'] ?? $preparedUserId;
        }

        if (! $preparedStamp) {
            // No voucher-eligible stamp — keep the Blade blank-line fallback.
            return collect();
        }

        $blank = static fn(string $label, int $order): array => [
            'role_label' => $label,
            'display_name' => null,
            'designation' => null,
            'sort_order' => $order,
            'stamp_url' => null,
            'signature_url' => null,
            'user_id' => null,
        ];

        $prepared = $blank('Prepared By', 0);
        if ($preparedStamp) {
            $prepared['display_name'] = ! empty($preparedStamp['signame']) ? (string) $preparedStamp['signame'] : null;
            $prepared['designation'] = ! empty($preparedStamp['sigdes']) ? (string) $preparedStamp['sigdes'] : null;
            $prepared['stamp_url'] = $preparedStamp['stampimg'] ?? null;
            $prepared['signature_url'] = $preparedStamp['signimg'] ?? null;
            $prepared['user_id'] = $preparedUserId ? (int) $preparedUserId : null;
        }

        return collect([
            $prepared,
            $blank('Checked By', 1),
            $blank('Authorized By', 2),
        ]);
    }

    /**
     * @return array{role_label: string, display_name: ?string, designation: ?string, sort_order: int, stamp_url: ?string, signature_url: ?string, user_id: ?int, _blocked?: bool}
     */
    protected function resolveSlot(VoucherSignatureSlot $slot, ?Company $company, ?string $module, string $docKind): array
    {
        $displayName = null;
        $designation = trim((string) ($slot->designation_override ?? ''));
        $stampUrl = null;
        $signatureUrl = null;
        $userId = null;
        $blocked = false;

        switch ($slot->assignee_type) {
            case VoucherSignatureSlot::ASSIGNEE_DEPARTMENT:
                $displayName = trim((string) ($slot->department->name ?? ''));
                break;

            case VoucherSignatureSlot::ASSIGNEE_USER:
                $user = $slot->user;
                $userId = $user?->id;
                $displayName = $user
                    ? trim((string) ($user->name ?: trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''))))
                    : '';
                if ($company && $userId) {
                    $stamp = $this->stampService->forUser($company, (int) $userId);
                    if ($stamp) {
                        if ($module && ! $this->stampService->canApply($stamp, $module, $docKind)) {
                            $blocked = true;
                        }
                        $stampUrl = $stamp['stampimg'] ?? null;
                        $signatureUrl = $stamp['signimg'] ?? null;
                        if ($designation === '' && ! empty($stamp['sigdes'])) {
                            $designation = (string) $stamp['sigdes'];
                        }
                        // Prefer company stamp signatory name when set.
                        if (! empty($stamp['signame'])) {
                            $displayName = (string) $stamp['signame'];
                        }
                    }
                }
                break;

            case VoucherSignatureSlot::ASSIGNEE_EMPLOYEE:
                $employee = $slot->employee;
                $displayName = $employee ? trim((string) ($employee->name ?? '')) : '';
                if ($designation === '' && $employee) {
                    $designation = trim((string) ($employee->designation ?? ''));
                }
                break;

            case VoucherSignatureSlot::ASSIGNEE_LABEL_ONLY:
            default:
                break;
        }

        return [
            'role_label' => trim((string) $slot->role_label) ?: 'Signature',
            'display_name' => $displayName !== '' ? $displayName : null,
            'designation' => $designation !== '' ? $designation : null,
            'sort_order' => (int) $slot->sort_order,
            'stamp_url' => $stampUrl,
            'signature_url' => $signatureUrl,
            'user_id' => $userId ? (int) $userId : null,
            '_blocked' => $blocked,
        ];
    }

    /**
     * Prefer UserStampSignatureService::firstEligible when present (newer deploys).
     * Fall back for hosts that got the resolver update without the service method.
     */
    protected function firstEligibleStamp(Company $company, string $module, string $kind): ?array
    {
        if (method_exists($this->stampService, 'firstEligible')) {
            return $this->stampService->firstEligible($company, $module, $kind);
        }

        $fallback = null;
        foreach ($this->stampService->listUsers($company) as $user) {
            $userId = (int) ($user['id'] ?? 0);
            if ($userId < 1) {
                continue;
            }
            $stamp = $this->stampService->forUser($company, $userId);
            if (! $stamp || ! $this->stampService->canApply($stamp, $module, $kind)) {
                continue;
            }
            if (! empty($stamp['stampimg']) || ! empty($stamp['signimg'])) {
                return $stamp;
            }
            $fallback ??= $stamp;
        }

        return $fallback;
    }
}
