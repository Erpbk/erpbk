<?php

namespace App\Console\Commands;

use App\Models\UserNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DedupeChequeBulletinNotificationsCommand extends Command
{
    protected $signature = 'notifications:dedupe-cheque-bulletin
                            {--company= : Limit to a single company id}
                            {--dry-run : Show how many would be dismissed without writing}';

    protected $description = 'Dismiss older undismissed cheque notifications so each user keeps only the latest per cheque on the bulletin';

    public function handle(): int
    {
        $companyOpt = $this->option('company');
        $dryRun = (bool) $this->option('dry-run');
        $now = now();

        $groupsQuery = UserNotification::query()
            ->select([
                'company_id',
                'user_id',
                'source_id',
                DB::raw('COUNT(*) as total'),
                DB::raw('MAX(id) as keep_id'),
            ])
            ->where('source_type', 'cheques')
            ->whereNotNull('source_id')
            ->where('source_id', '!=', 0)
            ->whereNull('dismissed_at')
            ->where('type', 'like', 'cheques.%')
            ->when($companyOpt !== null && $companyOpt !== '', function ($q) use ($companyOpt) {
                $q->where('company_id', (int) $companyOpt);
            })
            ->groupBy('company_id', 'user_id', 'source_id')
            ->havingRaw('COUNT(*) > 1');

        $groups = $groupsQuery->get();
        if ($groups->isEmpty()) {
            $this->info('No duplicate undismissed cheque notifications found.');

            return self::SUCCESS;
        }

        $dismissed = 0;
        foreach ($groups as $group) {
            $older = fn () => UserNotification::query()
                ->where('company_id', $group->company_id)
                ->where('user_id', $group->user_id)
                ->where('source_type', 'cheques')
                ->where('source_id', $group->source_id)
                ->whereNull('dismissed_at')
                ->where('type', 'like', 'cheques.%')
                ->where('id', '!=', $group->keep_id);

            $count = $older()->count();
            if ($count === 0) {
                continue;
            }

            if ($dryRun) {
                $dismissed += $count;
                $this->line(sprintf(
                    'company=%s user=%s cheque=%s keep=#%s dismiss=%d',
                    $group->company_id,
                    $group->user_id,
                    $group->source_id,
                    $group->keep_id,
                    $count
                ));
                continue;
            }

            $unread = $older()
                ->whereNull('read_at')
                ->update([
                    'dismissed_at' => $now,
                    'read_at' => $now,
                ]);

            $read = $older()
                ->whereNotNull('read_at')
                ->update([
                    'dismissed_at' => $now,
                ]);

            $groupDismissed = $unread + $read;
            $dismissed += $groupDismissed;
            $this->line(sprintf(
                'company=%s user=%s cheque=%s keep=#%s dismissed=%d',
                $group->company_id,
                $group->user_id,
                $group->source_id,
                $group->keep_id,
                $groupDismissed
            ));
        }

        if ($dryRun) {
            $this->info("Dry run: would dismiss {$dismissed} older cheque notification(s) across {$groups->count()} group(s).");
        } else {
            $this->info("Dismissed {$dismissed} older cheque notification(s) across {$groups->count()} group(s).");
        }

        return self::SUCCESS;
    }
}
