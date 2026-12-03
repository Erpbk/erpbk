<?php

namespace App\Console\Commands;

use App\Models\NotificationRule;
use App\Services\Notifications\RuleEvaluator;
use App\Services\Notifications\Types\Riders\UpcomingDutyEvaluator;
use Illuminate\Console\Command;

class DebugUpcomingDutyCommand extends Command
{
    protected $signature = 'notifications:debug-upcoming-duty
                            {--company= : Limit to a single company id}';

    protected $description = 'Dry-run upcoming duty matching (no WhatsApp/email sends)';

    public function handle(RuleEvaluator $evaluator, UpcomingDutyEvaluator $upcoming): int
    {
        $companyOpt = $this->option('company');
        $companyIds = $companyOpt
            ? [(int) $companyOpt]
            : $evaluator->approvedCompanyIds();

        if ($companyIds === []) {
            $this->info('No companies to evaluate.');

            return self::SUCCESS;
        }

        foreach ($companyIds as $companyId) {
            $rule = NotificationRule::query()
                ->where('company_id', $companyId)
                ->where('type_key', 'riders.upcoming_duty')
                ->first();

            $this->newLine();
            $this->info("Company {$companyId}");

            if (! $rule) {
                $this->warn('  No riders.upcoming_duty rule row.');
                continue;
            }
            if (! $rule->enabled) {
                $this->warn('  Rule disabled.');
                continue;
            }

            $report = $upcoming->dryRun($companyId, $rule);

            $this->line('  timezone: '.$report['timezone']);
            $this->line('  now: '.$report['now']);
            $this->line('  hours_before: '.$report['hours_before']);
            $this->line('  window: '.$report['from_date'].' .. '.$report['to_date'].' (ends '.$report['window_end'].')');
            $this->line('  channels: wa='.($report['send_whatsapp'] ? 'yes' : 'no').' email='.($report['send_email'] ? 'yes' : 'no'));
            $this->line('  whatsapp_connection_id: '.($report['whatsapp_connection_id'] ?? 'null'));
            $this->line('  project_ids filter: '.($report['project_ids'] === [] ? '(all)' : implode(',', $report['project_ids'])));
            $this->line('  roster rows in window: '.$report['roster_rows']);
            $this->line('  active riders with timed duty: '.$report['active_duty_riders']);

            if ($report['abort_reason'] !== null) {
                $this->warn('  abort: '.$report['abort_reason']);
                continue;
            }

            if ($report['matches'] === []) {
                $this->warn('  No riders inside hours_before window.');
                continue;
            }

            $this->table(
                ['rider_id', 'code', 'name', 'duty', 'hours_left', 'phone', 'wa', 'email', 'notes'],
                array_map(static function (array $m) {
                    return [
                        $m['rider_id'],
                        $m['rider_code'],
                        $m['rider_name'],
                        $m['duty_at'],
                        $m['hours_left'],
                        $m['phone'] ?? '-',
                        $m['whatsapp'],
                        $m['email'],
                        $m['notes'] !== [] ? implode('; ', $m['notes']) : '',
                    ];
                }, $report['matches'])
            );
        }

        $this->newLine();
        $this->info('Dry-run complete. No notifications were sent.');

        return self::SUCCESS;
    }
}
