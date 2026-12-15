<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\CompanyLocationProfile;
use App\Models\ExpenseAccount;
use App\Models\RiderLabourContract;
use App\Models\Riders;
use App\Models\Settings;
use App\Support\CompanyContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class RiderLabourContractController extends AppBaseController
{
    public function form(Request $request, $company_slug, $riderId)
    {
        $rider = Riders::query()->with('country')->findOrFail((int) $riderId);
        $accountId = (int) $request->query('account_id', 0);
        $contractId = (int) $request->query('contract_id', 0);

        $contract = $contractId
            ? RiderLabourContract::query()->where('rider_id', $rider->id)->findOrFail($contractId)
            : null;

        $employer = $this->employerDetails();
        $employee = $this->employeeDetails($rider);
        $defaults = $this->formDefaults($rider, $contract);
        $savedContracts = RiderLabourContract::query()
            ->where('rider_id', $rider->id)
            ->orderByDesc('contract_date')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return view('visa_expenses.labour_contract_form', [
            'rider' => $rider,
            'accountId' => $accountId ?: null,
            'contract' => $contract,
            'employer' => $employer,
            'employee' => $employee,
            'defaults' => $defaults,
            'savedContracts' => $savedContracts,
            'emirates' => $this->emirates(),
            'weekDays' => $this->weekDays(),
        ]);
    }

    public function store(Request $request, $company_slug)
    {
        $data = $this->validatedPayload($request);
        $rider = Riders::query()->findOrFail((int) $data['rider_id']);

        $contract = new RiderLabourContract;
        $this->fillContract($contract, $data, $rider);
        $contract->created_by = Auth::id();
        $contract->updated_by = Auth::id();
        $contract->save();
        $this->syncRiderWpsSalary($rider, (float) $contract->total_salary);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Labour contract saved.',
                'id' => $contract->id,
                'print_url' => route('riderLabourContracts.print', $contract->id),
                'pdf_url' => route('riderLabourContracts.pdf', $contract->id),
                'edit_url' => route('riderLabourContracts.form', [
                    'riderId' => $rider->id,
                    'contract_id' => $contract->id,
                    'account_id' => $contract->expense_account_id,
                ]),
            ]);
        }

        return redirect()
            ->back()
            ->with('success', 'Labour contract saved.');
    }

    public function update(Request $request, $company_slug, $id)
    {
        $contract = RiderLabourContract::query()->findOrFail((int) $id);
        $data = $this->validatedPayload($request);
        $rider = Riders::query()->findOrFail((int) $data['rider_id']);

        $this->fillContract($contract, $data, $rider);
        $contract->updated_by = Auth::id();
        $contract->save();
        $this->syncRiderWpsSalary($rider, (float) $contract->total_salary);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Labour contract updated.',
                'id' => $contract->id,
                'print_url' => route('riderLabourContracts.print', $contract->id),
                'pdf_url' => route('riderLabourContracts.pdf', $contract->id),
            ]);
        }

        return redirect()
            ->back()
            ->with('success', 'Labour contract updated.');
    }

    public function print($company_slug, $id)
    {
        $contract = RiderLabourContract::query()->with('rider.country')->findOrFail((int) $id);

        return view('visa_expenses.labour_contract_print', $this->printPayload($contract));
    }

    public function pdf($company_slug, $id)
    {
        $contract = RiderLabourContract::query()->with('rider.country')->findOrFail((int) $id);
        $payload = $this->printPayload($contract);
        $name = preg_replace('/[^\w\- ]+/', '', (string) ($payload['employee']['Name'] ?? 'Rider')) ?: 'Rider';
        $filename = 'Labour Contract - '.$name.'.pdf';

        return Pdf::loadView('visa_expenses.labour_contract_print', $payload)
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }

    public function destroy(Request $request, $company_slug, $id)
    {
        $contract = RiderLabourContract::query()->findOrFail((int) $id);
        $contract->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Labour contract deleted.']);
        }

        return redirect()->back()->with('success', 'Labour contract deleted.');
    }

    private function validatedPayload(Request $request): array
    {
        $data = $request->validate([
            'rider_id' => 'required|integer',
            'expense_account_id' => 'nullable|integer',
            'contract_type' => 'nullable|string|max:191',
            'work_permit_type' => 'nullable|string|max:191',
            'work_style' => 'nullable|string|max:64',
            'transaction_no' => 'nullable|string|max:191',
            'job_offer_no' => 'nullable|string|max:191',
            'contract_date' => 'nullable|date',
            'profession' => 'nullable|string|max:191',
            'work_locations' => 'nullable|array',
            'work_locations.*' => 'string|max:64',
            'working_hours' => 'nullable|string|max:64',
            'probation_months' => 'nullable|integer|min:1|max:6',
            'annual_leave' => 'nullable|string|max:64',
            'weekly_rest_days' => 'nullable|array',
            'weekly_rest_days.*' => 'string|max:32',
            'term_years' => 'nullable|integer|min:1|max:3',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'notice_months' => 'nullable|integer|min:1|max:3',
            'renewal_text' => 'nullable|string|max:255',
            'basic_salary' => 'nullable|numeric|min:0',
            'housing_allowance' => 'nullable|numeric|min:0',
            'transport_allowance' => 'nullable|numeric|min:0',
            'noncompete_period' => 'nullable|string|max:64',
            'noncompete_area' => 'nullable|array',
            'noncompete_area.*' => 'string|max:64',
            'training_cost' => 'nullable|numeric|min:0',
            'refund_period_text' => 'nullable|string|max:191',
        ]);

        if (! empty($data['expense_account_id'])) {
            ExpenseAccount::query()->visa()->whereKey((int) $data['expense_account_id'])->firstOrFail();
        }

        return $data;
    }

    private function fillContract(RiderLabourContract $contract, array $data, Riders $rider): void
    {
        $basic = (float) ($data['basic_salary'] ?? 0);
        $housing = (float) ($data['housing_allowance'] ?? 0);
        $transport = (float) ($data['transport_allowance'] ?? 0);

        $contract->fill([
            'rider_id' => $rider->id,
            'expense_account_id' => $data['expense_account_id'] ?? null,
            'contract_type' => $data['contract_type'] ?? 'Employment Contract – Full Work',
            'work_permit_type' => $data['work_permit_type'] ?? null,
            'work_style' => $data['work_style'] ?? null,
            'transaction_no' => $data['transaction_no'] ?? null,
            'job_offer_no' => $data['job_offer_no'] ?? null,
            'contract_date' => $data['contract_date'] ?? null,
            'profession' => $data['profession'] ?? null,
            'work_locations' => array_values($data['work_locations'] ?? []),
            'working_hours' => $data['working_hours'] ?? null,
            'probation_months' => $data['probation_months'] ?? null,
            'annual_leave' => $data['annual_leave'] ?? null,
            'weekly_rest_days' => array_values($data['weekly_rest_days'] ?? []),
            'term_years' => $data['term_years'] ?? null,
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'notice_months' => $data['notice_months'] ?? null,
            'renewal_text' => $data['renewal_text'] ?? null,
            'basic_salary' => $basic,
            'housing_allowance' => $housing,
            'transport_allowance' => $transport,
            'total_salary' => $basic + $housing + $transport,
            'noncompete_period' => $data['noncompete_period'] ?? null,
            'noncompete_area' => array_values($data['noncompete_area'] ?? []),
            'training_cost' => (float) ($data['training_cost'] ?? 0),
            'refund_period_text' => $data['refund_period_text'] ?? null,
            'employer_snapshot' => $this->employerDetails(),
            'employee_snapshot' => $this->employeeDetails($rider),
        ]);
    }

    /**
     * Push labour-contract total salary onto the rider so Rider Report → WPS uses it.
     */
    private function syncRiderWpsSalary(Riders $rider, float $totalSalary): void
    {
        if (! Schema::hasColumn('riders', 'wps_salary')) {
            return;
        }

        $rider->wps_salary = round($totalSalary, 2);
        $rider->save();
    }

    private function formDefaults(Riders $rider, ?RiderLabourContract $contract): array
    {
        if ($contract) {
            return [
                'contract_type' => $contract->contract_type,
                'work_permit_type' => $contract->work_permit_type,
                'work_style' => $contract->work_style,
                'transaction_no' => $contract->transaction_no,
                'job_offer_no' => $contract->job_offer_no,
                'contract_date' => optional($contract->contract_date)->format('Y-m-d'),
                'profession' => $contract->profession,
                'work_locations' => $contract->work_locations ?? [],
                'working_hours' => $contract->working_hours,
                'probation_months' => $contract->probation_months,
                'annual_leave' => $contract->annual_leave,
                'weekly_rest_days' => $contract->weekly_rest_days ?? [],
                'term_years' => $contract->term_years,
                'start_date' => optional($contract->start_date)->format('Y-m-d'),
                'end_date' => optional($contract->end_date)->format('Y-m-d'),
                'notice_months' => $contract->notice_months,
                'renewal_text' => $contract->renewal_text,
                'basic_salary' => (float) $contract->basic_salary,
                'housing_allowance' => (float) $contract->housing_allowance,
                'transport_allowance' => (float) $contract->transport_allowance,
                'total_salary' => (float) $contract->total_salary,
                'noncompete_period' => $contract->noncompete_period,
                'noncompete_area' => $contract->noncompete_area ?? [],
                'training_cost' => (float) $contract->training_cost,
                'refund_period_text' => $contract->refund_period_text,
            ];
        }

        $today = now()->toDateString();

        return [
            'contract_type' => 'Employment Contract – Full Work',
            'work_permit_type' => 'Recruiting a worker from outside the country',
            'work_style' => 'Full Work',
            'transaction_no' => '',
            'job_offer_no' => '',
            'contract_date' => $today,
            'profession' => $rider->designation ?: 'Motorcyclist',
            'work_locations' => ['Dubai'],
            'working_hours' => '8 Hours',
            'probation_months' => 6,
            'annual_leave' => '30 Days',
            'weekly_rest_days' => ['Sunday'],
            'term_years' => 2,
            'start_date' => $today,
            'end_date' => Carbon::parse($today)->addYears(2)->format('Y-m-d'),
            'notice_months' => 1,
            'renewal_text' => 'Renewable for similar or shorter period(s)',
            'basic_salary' => 500,
            'housing_allowance' => 500,
            'transport_allowance' => 600,
            'total_salary' => 1600,
            'noncompete_period' => '2 Years',
            'noncompete_area' => $this->emirates(),
            'training_cost' => 8000,
            'refund_period_text' => '1 Year of start',
        ];
    }

    private function employerDetails(): array
    {
        $companyId = CompanyContext::id();
        $company = $companyId ? Company::query()->find($companyId) : null;
        $vals = [];
        if ($companyId && Schema::hasTable('company_location_profiles')) {
            $ho = CompanyLocationProfile::query()
                ->where('company_id', $companyId)
                ->where('entity_type', CompanyLocationProfile::TYPE_HEAD_OFFICE)
                ->first();
            $vals = is_array($ho?->vals) ? $ho->vals : [];
        }

        $setting = static function (string $name) use ($companyId): string {
            if (! $companyId || ! Schema::hasTable('settings')) {
                return '';
            }

            return (string) (Settings::query()
                ->where('company_id', $companyId)
                ->where('name', $name)
                ->value('value') ?? '');
        };

        return [
            'Establishment Name' => (string) ($vals['name'] ?? $company?->name ?? '—'),
            'Establishment No.' => (string) ($vals['mono'] ?? $setting('mohre_establishment_no') ?: '—'),
            'Represented by' => (string) ($setting('labour_contract_representative') ?: $setting('company_owner_name') ?: '—'),
            'Passport No.' => (string) ($setting('labour_contract_rep_passport') ?: '—'),
            'Nationality' => (string) ($setting('labour_contract_rep_nationality') ?: '—'),
            'Title' => (string) ($setting('labour_contract_rep_title') ?: 'Authorized Owner – Managing Director'),
            'Emirate' => (string) ($vals['emirate'] ?? $company?->city ?? 'Dubai'),
            'Telephone Number' => (string) ($vals['phone'] ?? $company?->phone ?? '—'),
            'Email' => (string) ($vals['email'] ?? $company?->email ?? '—'),
            'Trade License' => (string) ($vals['tlno'] ?? $setting('trade_license') ?: ''),
            'Website' => (string) ($vals['web'] ?? $setting('company_website') ?: ''),
        ];
    }

    private function employeeDetails(Riders $rider): array
    {
        $phone = trim((string) ($rider->personal_contact ?: $rider->company_contact ?: ''));
        $nationality = $rider->country?->name
            ?? (is_numeric($rider->nationality) ? '—' : (string) ($rider->nationality ?: '—'));

        $fmt = static function ($value): string {
            if ($value === null || $value === '') {
                return '—';
            }
            try {
                return Carbon::parse($value)->format('d M Y');
            } catch (\Throwable $e) {
                return (string) $value;
            }
        };

        $academic = Schema::hasColumn('riders', 'academic_qualification')
            ? (string) ($rider->academic_qualification ?: '—')
            : '—';

        return [
            'Name' => (string) ($rider->name ?: '—'),
            'Nationality' => $nationality !== '' ? $nationality : '—',
            'Date of Birth' => $fmt($rider->dob),
            'Passport Number' => (string) ($rider->passport ?: '—'),
            'Passport Expiry' => $fmt($rider->passport_expiry),
            'Telephone Number' => $phone !== '' ? $phone : '—',
            'Emirates ID' => (string) ($rider->emirate_id ?: '—'),
            'Labour Card Number' => (string) ($rider->labor_card_number ?: '—'),
            'Person Code' => (string) ($rider->person_code ?: '—'),
            'Occupation' => (string) ($rider->designation ?: '—'),
            'Date of Joining' => $fmt($rider->doj),
            'Academic Qualification' => $academic !== '' ? $academic : '—',
        ];
    }

    private function printPayload(RiderLabourContract $contract): array
    {
        $employer = $contract->employer_snapshot ?: $this->employerDetails();
        $employee = $contract->employee_snapshot
            ?: $this->employeeDetails($contract->rider ?? Riders::query()->findOrFail($contract->rider_id));

        return [
            'contract' => $contract,
            'employer' => $employer,
            'employee' => $employee,
            'sections' => $this->printSections($contract, $employer, $employee),
        ];
    }

    private function printSections(RiderLabourContract $c, array $employer, array $employee): array
    {
        $loc = $this->formatLocations($c->work_locations ?? []);
        $rest = $this->formatWeeklyRest($c->weekly_rest_days ?? []);
        $ncArea = $this->formatLocations($c->noncompete_area ?? []);
        $contractDate = $c->contract_date
            ? $c->contract_date->format('l').', '.$c->contract_date->format('d/m/Y')
            : '—';

        return [
            'Contract Information' => [
                ['Contract Type', $c->contract_type ?: '—'],
                ['Work Permit Type', $c->work_permit_type ?: '—'],
                ['Work Style', $c->work_style ?: '—'],
                ['Transaction Number', $c->transaction_no ?: '—'],
                ['Job Offer No.', $c->job_offer_no ?: '—'],
                ['Contract Date', $contractDate],
            ],
            'First Party – Employer' => collect($employer)
                ->except(['Trade License', 'Website'])
                ->map(fn ($v, $k) => [$k, $v ?: '—'])
                ->values()
                ->all(),
            'Second Party – Employee' => collect($employee)
                ->map(fn ($v, $k) => [$k, $v ?: '—'])
                ->values()
                ->all(),
            'Article 1 – Working Days & Hours' => [
                ['Profession', $c->profession ?: '—'],
                ['Work Location', $loc],
                ['Ordinary Working Hours', $c->working_hours ?: '—'],
                ['Probation Period', $c->probation_months ? $c->probation_months.' '.Str::plural('Month', $c->probation_months) : '—'],
                ['Paid Annual Leave', $c->annual_leave ?: '—'],
                ['Weekly Rest', $rest],
            ],
            'Article 2 – Contract Details' => [
                ['Contract Term', $c->term_years ? $c->term_years.' '.Str::plural('Year', $c->term_years) : '—'],
                ['Start Date', optional($c->start_date)->format('d/m/Y') ?: '—'],
                ['End Date', optional($c->end_date)->format('d/m/Y') ?: '—'],
                ['Notice Period', $c->notice_months ? $c->notice_months.' '.Str::plural('Month', $c->notice_months).' (both parties)' : '—'],
                ['Renewal', $c->renewal_text ?: '—'],
            ],
            'Article 3 – Salary Details (AED / month)' => [
                ['Basic Salary', 'AED '.number_format((float) $c->basic_salary, 0)],
                ['Housing Allowance', 'AED '.number_format((float) $c->housing_allowance, 0)],
                ['Transport Allowance', 'AED '.number_format((float) $c->transport_allowance, 0)],
                ['Total Salary', 'AED '.number_format((float) $c->total_salary, 0)],
            ],
            'Article 4 – Additional Terms' => [
                ['Non-Compete Period', $c->noncompete_period ?: '—'],
                ['Non-Compete Area', $ncArea],
                ['Training Cost (AED)', 'AED '.number_format((float) $c->training_cost, 0)],
                ['Refund applies if employee resigns within', $c->refund_period_text ?: '—'],
            ],
        ];
    }

    private function formatLocations(array $list): string
    {
        $list = array_values(array_filter($list));
        if ($list === []) {
            return '—';
        }
        if (count($list) >= count($this->emirates())) {
            return 'UAE – All 7 Emirates';
        }

        return 'UAE – '.implode(', ', $list);
    }

    private function formatWeeklyRest(array $days): string
    {
        $days = array_values(array_filter($days));
        if ($days === []) {
            return '—';
        }
        $n = count($days);

        return $n.' '.Str::plural('Day', $n).' ('.implode(', ', $days).') – full pay';
    }

    private function emirates(): array
    {
        return ['Abu Dhabi', 'Dubai', 'Sharjah', 'Ajman', 'Umm Al Quwain', 'Ras Al Khaimah', 'Fujairah'];
    }

    private function weekDays(): array
    {
        return ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    }
}
