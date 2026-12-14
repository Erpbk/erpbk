<?php

namespace App\Services\Voucher;

use App\Helpers\Account;
use App\Helpers\Common;
use App\Helpers\Currency;
use App\Helpers\General;
use App\Models\Accounts;
use App\Models\Employee;
use App\Models\ExpenseAccount;
use App\Models\Riders;
use App\Models\Settings;
use App\Models\User;
use App\Models\visa_expenses;
use App\Models\visa_installment_plan;
use App\Models\Vouchers;
use App\Services\Agreements\AgreementPdfBranding;
use App\Support\CompanyContext;
use App\Support\RiderPaymentVoucherDefaults;

/**
 * View-model for Visa Expense (LV) and Visa Loan Installment (VL) vouchers,
 * using the same document chrome as Rider-module / Payment vouchers.
 */
class VisaExpenseVoucherViewData
{
    /** @var list<string> */
    public const DOCUMENT_TYPES = ['LV', 'VL'];

    public function __construct(
        protected AgreementPdfBranding $branding,
        protected VoucherSignatureResolver $signatureResolver
    ) {}

    public function supports(Vouchers $voucher): bool
    {
        return in_array(strtoupper((string) $voucher->voucher_type), self::DOCUMENT_TYPES, true);
    }

    /**
     * Document view-model for an unpaid / not-yet-vouchered Visa Expense entry
     * (same LV chrome as vouchers.show_modal).
     *
     * @return array<string, mixed>
     */
    public function buildFromExpense(visa_expenses $expense): array
    {
        $ghost = new Vouchers([
            'company_id' => $expense->company_id,
            'voucher_type' => 'LV',
            'amount' => $expense->amount,
            'billing_month' => $expense->billing_month,
            'trans_date' => $expense->date,
            'remarks' => $expense->detail,
            'ref_id' => $expense->id,
            'reference_number' => $expense->reference_number ?? null,
            'payment_type' => null,
            'Created_By' => $expense->created_by ?? $expense->Created_By ?? null,
            'created_by' => $expense->created_by ?? $expense->Created_By ?? null,
        ]);
        $ghost->setAttribute('id', $expense->id);
        $ghost->setRelation('transactions', collect());

        $doc = $this->build($ghost);
        $doc['voucherNo'] = 'VE-'.str_pad((string) $expense->id, 4, '0', STR_PAD_LEFT);
        $doc['referenceNo'] = $doc['voucherNo'];
        $doc['voucherTypeCode'] = 'LV';
        if (strtolower((string) ($expense->payment_status ?? '')) !== 'paid') {
            $doc['paymentMode'] = 'Unpaid';
            $doc['paymentType'] = 'Unpaid';
            $doc['paidBy'] = '—';
        }

        return $doc;
    }

    /**
     * @return array<string, mixed>
     */
    public function build(Vouchers $voucher): array
    {
        $voucher->loadMissing(['transactions.account']);

        $settings = RiderPaymentVoucherDefaults::all();
        $brand = $this->branding->forCompany(CompanyContext::id() ?? $voucher->company_id);
        $currencyCode = Currency::code();
        $amount = round((float) ($voucher->amount ?? 0), 2);
        if ($amount < 0.00001) {
            $amount = round((float) $voucher->transactions->sum('debit'), 2);
        }

        $typeCode = strtoupper((string) $voucher->voucher_type);
        $typeLabel = General::VoucherType($typeCode) ?: $typeCode;
        $voucherNo = $typeCode.'-'.str_pad((string) $voucher->id, 4, '0', STR_PAD_LEFT);

        $context = $this->resolveContext($voucher, $typeCode);
        $partyAccount = $context['partyAccount'];
        $counterAccount = $this->counterAccount($voucher, $partyAccount?->id);

        $narration = $this->resolveDocumentNarration(
            $voucher,
            trim((string) ($context['defaultNarration'] ?? '')),
            $typeLabel
        );
        // Remarks may contain light markup (<b>); keep a safe HTML string for the document.
        if ($narration !== '' && $narration !== '—' && $narration !== '-') {
            $narration = strip_tags($narration, '<b><strong><i><em><br>');
        }

        $amountInWords = Account::convertNumberToWord(number_format($amount, 2, '.', ''));
        if (is_string($amountInWords) && $amountInWords !== '') {
            $amountInWords = ucwords(strtolower($amountInWords)).' Only';
        } else {
            $amountInWords = '—';
        }

        $attach = trim((string) ($voucher->attach_file ?? ''));
        $attachmentUrl = $attach !== '' ? voucher_attachment_url($attach) : null;

        $typedPaymentMode = $this->paymentTypeLabel($voucher->payment_type);
        $fallbackPaymentType = $typeCode === 'VL' ? 'Loan Installment' : 'Visa Expense';
        // Document "Payment Type" mirrors voucher kind (matches LV/VL print layout).
        $paymentType = $typeLabel ?: $fallbackPaymentType;
        // Prefer bank/cheque mode when set; otherwise show visa status / installment as the mode cue.
        $paymentMode = $typedPaymentMode !== '—'
            ? $typedPaymentMode
            : (trim((string) ($context['detailValue'] ?? '')) !== ''
                ? (string) $context['detailValue']
                : $fallbackPaymentType);

        $referenceNo = trim((string) ($voucher->reference_number ?? ''));
        if ($referenceNo === '' && ! empty($context['detailLabel']) && ! empty($context['detailValue']) && $typedPaymentMode !== '—') {
            $referenceNo = (string) $context['detailValue'];
        }
        if ($referenceNo === '') {
            $referenceNo = $voucherNo;
        }

        $billingMonth = $voucher->billing_month
            ? Common::MonthFormat($voucher->billing_month)
            : '—';
        $detailLabel = (string) ($context['detailLabel'] ?? ($typeCode === 'VL' ? 'Installment' : 'Visa Status'));
        $detailValue = trim((string) ($context['detailValue'] ?? '')) ?: '—';
        $voucherDate = $voucher->trans_date
            ? Common::DateFormat($voucher->trans_date)
            : '—';
        $payeeName = $context['payeeName'] ?: '—';
        $counterAccountLabel = $this->accountLabel($counterAccount);
        // Paid By = bank/cash (or payment mode), never the same party as Paid To.
        $paidBy = $counterAccountLabel;
        if ($paidBy === '' || $paidBy === '—' || $paidBy === '-') {
            $paidBy = $typedPaymentMode !== '' && $typedPaymentMode !== '—' && $typedPaymentMode !== '-'
                ? $typedPaymentMode
                : '—';
        }

        $allocations = collect([[
            'line_label' => $detailValue,
            'billing_month' => $billingMonth,
            'payment' => $amount,
        ]]);

        $companyId = CompanyContext::id() ?? $voucher->company_id;

        return [
            'voucher' => $voucher,
            'settings' => $settings,
            'brand' => $brand,
            'documentTitle' => strtoupper($typeLabel),
            'companyName' => $brand['name'] ?? ($brand['company_name'] ?? '—'),
            'logoSrc' => $brand['logo_src'] ?? ($brand['logo_url'] ?? null),
            'companyTrn' => (string) ($brand['trn'] ?? $brand['vat_number'] ?? ''),
            'companyPhone' => (string) ($brand['phone'] ?? ''),
            'companyEmail' => (string) ($brand['email'] ?? ''),
            'companyAddress' => (string) ($brand['address'] ?? ''),
            'voucherNo' => $voucherNo,
            'referenceNo' => $referenceNo,
            'voucherDate' => $voucherDate,
            'paymentDate' => $voucherDate,
            'payeeName' => $payeeName,
            'riderCode' => $context['payeeCode'] ?: '—',
            'riderModuleLabel' => $context['personLabel'] ?? 'Rider',
            'billingMonth' => $billingMonth,
            'counterAccount' => $counterAccountLabel,
            'paidBy' => $paidBy,
            'createdBy' => $this->userName($voucher->Created_By ?? $voucher->created_by) ?: '—',
            'voucherTypeLabel' => $typeLabel,
            'voucherTypeCode' => $typeCode,
            'paymentMode' => $paymentMode,
            'paymentType' => $paymentType,
            'detailLabel' => $detailLabel,
            'detailValue' => $detailValue,
            'visaStatus' => $typeCode === 'LV' ? $detailValue : null,
            'amount' => $amount,
            'allocatedTotal' => $amount,
            'allocations' => $allocations,
            'lineColumnLabel' => $detailLabel,
            'currencyCode' => $currencyCode,
            'narration' => $narration,
            'amountInWords' => $amountInWords,
            'attachmentUrl' => $attachmentUrl,
            'attachmentName' => $attach !== '' ? basename($attach) : null,
            'postedTransactions' => $voucher->transactions ?? collect(),
            'finDetail' => null,
            'isVisaExpenseDocument' => true,
            'formatMoney' => static fn (float $n) => Currency::format($n),
            'moduleBadge' => trim((string) Settings::getMenuLabel('visa_expenses') ?: 'Visa Expense').' - '.$typeCode,
            'signatureSlots' => $this->signatureResolver->slotsFor(
                $typeCode,
                $companyId,
                VoucherSignatureResolver::MODULE_VOUCHERS,
                VoucherSignatureResolver::DOC_KIND_VOUCHER
            ),
        ];
    }

    /**
     * @return array{
     *   payeeName: string,
     *   payeeCode: string,
     *   personLabel: string,
     *   partyAccount: ?Accounts,
     *   detailLabel: ?string,
     *   detailValue: ?string,
     *   defaultNarration: ?string
     * }
     */
    private function resolveContext(Vouchers $voucher, string $typeCode): array
    {
        $empty = [
            'payeeName' => '',
            'payeeCode' => '',
            'personLabel' => 'Rider',
            'partyAccount' => null,
            'detailLabel' => null,
            'detailValue' => null,
            'defaultNarration' => null,
        ];

        if ($typeCode === 'LV') {
            $expense = visa_expenses::withTrashed()->find($voucher->ref_id);
            if (! $expense) {
                $person = $this->personFromVoucherTransactions($voucher);
                $party = $this->partyAccountFromPerson($person['rider'], $person['employee'])
                    ?: $this->debitAccount($voucher);

                return array_merge($empty, [
                    'payeeName' => $person['name'],
                    'payeeCode' => $person['code'],
                    'personLabel' => $person['label'],
                    'partyAccount' => $party,
                    'detailLabel' => 'Visa Status',
                ]);
            }

            $person = $this->personFromExpense($expense);
            if ($person['name'] === '' || (! $person['rider'] && ! $person['employee'])) {
                $fromTx = $this->personFromVoucherTransactions($voucher);
                if ($fromTx['name'] !== '' || $fromTx['rider'] || $fromTx['employee']) {
                    $person = $fromTx;
                }
            }
            $party = $this->partyAccountFromPerson($person['rider'], $person['employee'])
                ?: $this->debitAccount($voucher);

            return [
                'payeeName' => $person['name'],
                'payeeCode' => $person['code'],
                'personLabel' => $person['label'],
                'partyAccount' => $party,
                'detailLabel' => 'Visa Status',
                'detailValue' => trim((string) ($expense->visa_status ?? '')) ?: null,
                'defaultNarration' => trim((string) ($expense->detail ?? '')) ?: null,
            ];
        }

        $plan = visa_installment_plan::withTrashed()->find($voucher->ref_id);
        if (! $plan) {
            // No installment plan: still try party from voucher ledger lines.
            $person = $this->personFromVoucherTransactions($voucher);
            $party = $this->partyAccountFromPerson($person['rider'], $person['employee'])
                ?: $this->debitAccount($voucher);

            return array_merge($empty, [
                'payeeName' => $person['name'],
                'payeeCode' => $person['code'],
                'personLabel' => $person['label'],
                'partyAccount' => $party,
                'detailLabel' => 'Installment',
            ]);
        }

        $expenseAccount = ExpenseAccount::query()->find($plan->rider_id);
        $person = $this->personFromExpenseAccount($expenseAccount);
        // expense_accounts.rider_id may be empty — resolve rider/employee from voucher accounts.
        if ($person['name'] === '' || (! $person['rider'] && ! $person['employee'])) {
            $fromTx = $this->personFromVoucherTransactions($voucher);
            if ($fromTx['name'] !== '' || $fromTx['rider'] || $fromTx['employee']) {
                $person = $fromTx;
            }
        }
        $party = $this->partyAccountFromPerson($person['rider'], $person['employee'])
            ?: ($expenseAccount?->account_id ? Accounts::query()->find($expenseAccount->account_id) : null)
            ?: $this->debitAccount($voucher);

        $installmentNo = null;
        if (is_string($plan->narration) && preg_match('/installment\s+(\d+)/i', $plan->narration, $m)) {
            $installmentNo = $m[1];
        }

        return [
            'payeeName' => $person['name'] ?: (string) ($expenseAccount->name ?? ''),
            'payeeCode' => $person['code'] ?: (string) ($plan->rider_id ?? ''),
            'personLabel' => $person['label'],
            'partyAccount' => $party,
            'detailLabel' => 'Installment',
            'detailValue' => $installmentNo,
            'defaultNarration' => trim((string) ($plan->narration ?? '')) ?: null,
        ];
    }

    /**
     * @return array{name: string, code: string, label: string, rider: ?Riders, employee: ?Employee}
     */
    private function personFromExpense(visa_expenses $expense): array
    {
        if ($expense->employee_id) {
            $employee = Employee::withTrashed()->find($expense->employee_id);
            if ($employee) {
                return [
                    'name' => (string) ($employee->name ?? ''),
                    'code' => (string) ($employee->employee_id ?? $employee->id ?? ''),
                    'label' => 'Employee',
                    'rider' => null,
                    'employee' => $employee,
                ];
            }
        }

        if ($expense->rider_id) {
            $rider = Riders::withTrashed()->find($expense->rider_id);
            if ($rider) {
                return [
                    'name' => (string) ($rider->name ?? ''),
                    'code' => (string) ($rider->rider_id ?? $rider->id ?? ''),
                    'label' => 'Rider',
                    'rider' => $rider,
                    'employee' => null,
                ];
            }
        }

        $account = ExpenseAccount::query()->find($expense->expense_account_id);

        return $this->personFromExpenseAccount($account);
    }

    /**
     * @return array{name: string, code: string, label: string, rider: ?Riders, employee: ?Employee}
     */
    private function personFromExpenseAccount(?ExpenseAccount $account): array
    {
        if (! $account) {
            return ['name' => '', 'code' => '', 'label' => 'Rider', 'rider' => null, 'employee' => null];
        }

        if ($account->employee_id) {
            $employee = Employee::withTrashed()->find($account->employee_id);
            if ($employee) {
                return [
                    'name' => (string) ($employee->name ?? $account->name ?? ''),
                    'code' => (string) ($employee->employee_id ?? $employee->id ?? ''),
                    'label' => 'Employee',
                    'rider' => null,
                    'employee' => $employee,
                ];
            }
        }

        if ($account->rider_id) {
            $rider = Riders::withTrashed()->find($account->rider_id);
            if ($rider) {
                return [
                    'name' => (string) ($rider->name ?? $account->name ?? ''),
                    'code' => (string) ($rider->rider_id ?? $rider->id ?? ''),
                    'label' => 'Rider',
                    'rider' => $rider,
                    'employee' => null,
                ];
            }
        }

        // No rider_id/employee_id on expense account — try linked GL account ref.
        if ($account->account_id) {
            $gl = Accounts::query()->find($account->account_id);
            $fromGl = $this->personFromAccount($gl);
            if ($fromGl['name'] !== '' || $fromGl['rider'] || $fromGl['employee']) {
                if ($fromGl['name'] === '' && ! empty($account->name)) {
                    $fromGl['name'] = (string) $account->name;
                }

                return $fromGl;
            }
        }

        return [
            'name' => (string) ($account->name ?? ''),
            'code' => (string) ($account->id ?? ''),
            'label' => 'Rider',
            'rider' => null,
            'employee' => null,
        ];
    }

    /**
     * Resolve rider/employee from voucher debit (or other party) ledger lines
     * when expense_accounts.rider_id is not stored.
     *
     * @return array{name: string, code: string, label: string, rider: ?Riders, employee: ?Employee}
     */
    private function personFromVoucherTransactions(Vouchers $voucher): array
    {
        $empty = ['name' => '', 'code' => '', 'label' => 'Rider', 'rider' => null, 'employee' => null];
        $transactions = $voucher->transactions ?? collect();
        if ($transactions->isEmpty()) {
            return $empty;
        }

        // Prefer debit side (person liability), then any non-empty party account.
        $ordered = $transactions
            ->sortByDesc(fn ($t) => (float) ($t->debit ?? 0))
            ->values();

        foreach ($ordered as $tx) {
            $account = $tx->account ?? Accounts::query()->find($tx->account_id ?? 0);
            $person = $this->personFromAccount($account);
            if ($person['name'] !== '' || $person['rider'] || $person['employee']) {
                return $person;
            }
        }

        return $empty;
    }

    /**
     * @return array{name: string, code: string, label: string, rider: ?Riders, employee: ?Employee}
     */
    private function personFromAccount(?Accounts $account): array
    {
        $empty = ['name' => '', 'code' => '', 'label' => 'Rider', 'rider' => null, 'employee' => null];
        if (! $account) {
            return $empty;
        }

        $refName = strtolower(trim((string) ($account->ref_name ?? '')));
        $refId = (int) ($account->ref_id ?? 0);

        if ($refId > 0 && in_array($refName, ['rider', 'riders'], true)) {
            $rider = Riders::withTrashed()->find($refId);
            if ($rider) {
                return [
                    'name' => (string) ($rider->name ?? $account->name ?? ''),
                    'code' => (string) ($rider->rider_id ?? $rider->id ?? ''),
                    'label' => 'Rider',
                    'rider' => $rider,
                    'employee' => null,
                ];
            }
        }

        if ($refId > 0 && in_array($refName, ['employee', 'employees'], true)) {
            $employee = Employee::withTrashed()->find($refId);
            if ($employee) {
                return [
                    'name' => (string) ($employee->name ?? $account->name ?? ''),
                    'code' => (string) ($employee->employee_id ?? $employee->id ?? ''),
                    'label' => 'Employee',
                    'rider' => null,
                    'employee' => $employee,
                ];
            }
        }

        // Last resort: account name if it looks like a person liability line.
        $name = trim((string) ($account->name ?? ''));
        if ($name !== '' && ! preg_match('/\b(cash|bank|petty)\b/i', $name)) {
            return [
                'name' => $name,
                'code' => (string) ($account->account_code ?? $account->id ?? ''),
                'label' => 'Rider',
                'rider' => null,
                'employee' => null,
            ];
        }

        return $empty;
    }

    private function partyAccountFromPerson(?Riders $rider, ?Employee $employee): ?Accounts
    {
        if ($rider) {
            return Accounts::query()
                ->where('ref_name', 'Rider')
                ->where('ref_id', $rider->id)
                ->first();
        }

        if ($employee) {
            return Accounts::query()
                ->where('ref_name', 'Employee')
                ->where('ref_id', $employee->id)
                ->first();
        }

        return null;
    }

    private function debitAccount(Vouchers $voucher): ?Accounts
    {
        $tx = $voucher->transactions
            ->first(fn ($t) => (float) ($t->debit ?? 0) > 0.00001)
            ?: $voucher->transactions->first();

        return $tx?->account;
    }

    private function counterAccount(Vouchers $voucher, ?int $partyAccountId): ?Accounts
    {
        $paymentFromId = (int) ($voucher->payment_from ?? 0);
        if ($paymentFromId > 0 && $paymentFromId !== (int) $partyAccountId) {
            $fromPayment = Accounts::query()->find($paymentFromId);
            if ($fromPayment) {
                return $fromPayment;
            }
        }

        $credit = $voucher->transactions->first(function ($t) use ($partyAccountId) {
            if ((float) ($t->credit ?? 0) <= 0.00001) {
                return false;
            }
            if ($partyAccountId && (int) $t->account_id === (int) $partyAccountId) {
                return false;
            }

            return true;
        });

        return $credit?->account
            ?: $voucher->transactions->first(fn ($t) => $partyAccountId
                ? (int) $t->account_id !== (int) $partyAccountId
                : true)?->account;
    }

    private function accountLabel(?Accounts $account): string
    {
        if (! $account) {
            return '—';
        }

        return trim(($account->account_code ? $account->account_code.'-' : '').($account->name ?? '')) ?: '—';
    }

    /**
     * Prefer ledger-line narration over generic remarks / type labels.
     */
    private function resolveDocumentNarration(Vouchers $voucher, string $defaultNarration, string $typeLabel): string
    {
        $remarks = trim((string) ($voucher->remarks ?? ''));
        $candidate = $remarks !== '' ? $remarks : $defaultNarration;

        $lineNarrations = $voucher->transactions
            ->map(static fn ($t) => trim((string) ($t->narration ?? '')))
            ->filter(static fn ($n) => $n !== '' && $n !== '-' && $n !== '—')
            ->unique(static fn ($n) => mb_strtolower($n))
            ->values();

        $primaryLine = (string) ($lineNarrations->first() ?? '');
        if ($this->isGenericNarration($candidate, $typeLabel) && $primaryLine !== '') {
            return $lineNarrations->count() === 1
                ? $primaryLine
                : $lineNarrations->implode('; ');
        }

        if ($candidate !== '') {
            return $candidate;
        }

        return $primaryLine !== '' ? $primaryLine : '—';
    }

    private function isGenericNarration(string $text, string $typeLabel = ''): bool
    {
        $n = trim($text);
        if ($n === '' || $n === '—' || $n === '-') {
            return true;
        }

        $lower = mb_strtolower($n);
        $generics = [
            'journal voucher',
            'salary payment',
            'advance payment',
            'advance loan',
            'payment',
            'payments voucher',
            'payment voucher',
            'visa expense',
            'loan installment',
        ];
        if (in_array($lower, $generics, true)) {
            return true;
        }

        return $typeLabel !== '' && strcasecmp($n, $typeLabel) === 0;
    }

    private function paymentTypeLabel(mixed $paymentType): string
    {
        $list = Account::payment_type_list();
        if (is_array($list) && array_key_exists($paymentType, $list)) {
            return (string) $list[$paymentType];
        }

        return $paymentType !== null && $paymentType !== '' ? (string) $paymentType : '—';
    }

    private function userName(mixed $userId): ?string
    {
        if (! $userId) {
            return null;
        }

        return User::query()->whereKey($userId)->value('name');
    }
}
