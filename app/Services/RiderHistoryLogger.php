<?php

namespace App\Services;

use App\Helpers\General;
use App\Models\Bikes;
use App\Models\Customers;
use App\Models\RiderHistory;
use Illuminate\Http\Request;
use App\Models\Riders;
use App\Models\Sims;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class RiderHistoryLogger
{
    /**
     * Prefer rider branch, then bike branch.
     */
    public static function resolveBranchId(?Riders $rider = null, ?Bikes $bike = null): ?int
    {
        if ($rider && !empty($rider->branch_id)) {
            return (int) $rider->branch_id;
        }
        if ($bike && !empty($bike->branch_id)) {
            return (int) $bike->branch_id;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $context  customer_id, fleet_supervisor, bike_number, history_status
     */
    public static function applyStructuredFields(array &$payload, array $context): void
    {
        if (Schema::hasColumn('rider_histories', 'customer_id') && array_key_exists('customer_id', $context)) {
            $payload['customer_id'] = $context['customer_id'];
        }
        if (Schema::hasColumn('rider_histories', 'fleet_supervisor') && array_key_exists('fleet_supervisor', $context)) {
            $payload['fleet_supervisor'] = $context['fleet_supervisor'];
        }
        if (Schema::hasColumn('rider_histories', 'bike_number') && array_key_exists('bike_number', $context)) {
            $payload['bike_number'] = $context['bike_number'];
        }
        if (Schema::hasColumn('rider_histories', 'history_status') && !empty($context['history_status'])) {
            $payload['history_status'] = $context['history_status'];
        }
    }

    public static function contextFromBikeAndRider(
        ?Riders $rider,
        ?Bikes $bike,
        ?string $historyStatus = null,
        ?string $customerId = null
    ): array {
        if ($rider && !$bike) {
            $bike = Bikes::where('rider_id', $rider->id)->first();
        }

        $resolvedStatus = $historyStatus;
        if ($resolvedStatus === null && $rider) {
            $resolvedStatus = Riders::historyStatusLabel($rider);
        }

        return [
            'customer_id' => $customerId ?? $rider?->customer_id ?? $bike?->customer_id,
            'fleet_supervisor' => $rider?->fleet_supervisor,
            'bike_number' => BikeHistoryLogger::bikeNumber($bike),
            'history_status' => $resolvedStatus,
        ];
    }

    /**
     * Snapshot project, branch, bike, fleet supervisor, and table status for rider history rows.
     *
     * @return array{context: array<string, mixed>, meta: array<string, mixed>}
     */
    public static function structuredHistorySnapshot(Riders $rider, ?Bikes $bike = null): array
    {
        $bike = $bike ?? Bikes::where('rider_id', $rider->id)->first();
        $badges = Riders::tableStatusBadges($rider);
        $projectName = $rider->customer_id
            ? optional(Customers::find($rider->customer_id))->name
            : null;

        $displayStatus = Riders::historyStatusLabel($rider);
        $cardId = trim((string) ($rider->rider_status_option ?? ''));

        return [
            'context' => self::contextFromBikeAndRider($rider, $bike, $displayStatus, $rider->customer_id),
            'meta' => [
                'employment_status' => $rider->status,
                'employment_label' => $badges['employment']['label'],
                'employment_badge' => $badges['employment']['badge'],
                'rider_status_option' => $cardId !== '' ? $cardId : null,
                'rider_status_option_label' => $badges['option']['label'] ?? null,
                'rider_status_option_badge' => $badges['option']['badge'] ?? null,
                'display_status' => $displayStatus,
                'project_name' => $projectName,
                'branch_id' => $rider->branch_id,
                'bike_id' => $bike?->id,
            ],
        ];
    }

    public static function record(
        int $riderId,
        string $eventType,
        string $title,
        ?string $details = null,
        array $meta = [],
        ?string $effectiveDate = null,
        ?int $branchId = null,
        array $context = []
    ): void {
        if (!Schema::hasTable('rider_histories')) {
            return;
        }

        $payload = [
            'rider_id' => $riderId,
            'event_type' => $eventType,
            'title' => $title,
            'details' => $details,
            'meta' => $meta ?: null,
            'effective_date' => $effectiveDate ?: now()->toDateString(),
            'created_by' => Auth::id(),
        ];

        if (Schema::hasColumn('rider_histories', 'branch_id') && $branchId !== null) {
            $payload['branch_id'] = $branchId;
        }

        self::applyStructuredFields($payload, $context);

        RiderHistory::create($payload);
    }

    /**
     * Build a foldable project-change payload for a single history row (no DB write).
     *
     * @return array{meta: array<string, mixed>, note: string}|null
     */
    public static function foldedProjectChange(
        ?string $oldCustomerId,
        ?string $newCustomerId,
        ?string $oldProjectName = null,
        ?string $newProjectName = null
    ): ?array {
        if ((string) $oldCustomerId === (string) $newCustomerId) {
            return null;
        }

        $oldName = $oldProjectName ?: '—';
        $newName = $newProjectName ?: '—';

        return [
            'meta' => [
                'project_change' => true,
                'old_customer_id' => $oldCustomerId,
                'new_customer_id' => $newCustomerId,
                'old_project_name' => $oldProjectName,
                'new_project_name' => $newProjectName,
            ],
            'note' => 'Project: '.$oldName.' → '.$newName,
        ];
    }

    /**
     * Build a foldable fleet-supervisor payload for a single history row (no DB write).
     *
     * @return array{meta: array<string, mixed>, note: string}|null
     */
    public static function foldedFleetSupervisorChange(?string $oldSupervisor, ?string $newSupervisor): ?array
    {
        if ((string) $oldSupervisor === (string) $newSupervisor) {
            return null;
        }

        return [
            'meta' => [
                'fleet_supervisor_change' => true,
                'previous_fleet_supervisor' => $oldSupervisor,
                'new_fleet_supervisor' => $newSupervisor,
            ],
            'note' => 'Fleet supervisor: '.($oldSupervisor ?: '—').' → '.($newSupervisor ?: '—'),
        ];
    }

    public static function appendDetailNote(?string $details, ?string $note): ?string
    {
        $details = $details !== null ? trim($details) : '';
        $note = $note !== null ? trim($note) : '';
        if ($details === '' && $note === '') {
            return null;
        }
        if ($details === '') {
            return $note;
        }
        if ($note === '' || str_contains($details, $note)) {
            return $details;
        }

        return $details.' — '.$note;
    }

    /**
     * Merge folded change payloads into meta + details for one history row.
     *
     * @param  array<string, mixed>  $meta
     * @param  list<array{meta: array<string, mixed>, note: string}|null>  $folded
     * @return array{0: array<string, mixed>, 1: ?string}
     */
    public static function mergeFoldedChanges(array $meta, ?string $details, array $folded): array
    {
        foreach ($folded as $item) {
            if ($item === null) {
                continue;
            }
            $meta = array_merge($meta, $item['meta'] ?? []);
            $details = self::appendDetailNote($details, $item['note'] ?? null);
        }

        return [$meta, $details];
    }

    public static function projectChange(
        int $riderId,
        ?string $oldCustomerId,
        ?string $newCustomerId,
        ?string $oldProjectName,
        ?string $newProjectName,
        string $effectiveDate,
        ?string $source = null,
        ?int $branchId = null,
        ?Riders $rider = null,
        ?Bikes $bike = null,
        ?array $extraFolded = null
    ): void {
        $projectFold = self::foldedProjectChange($oldCustomerId, $newCustomerId, $oldProjectName, $newProjectName);
        if ($projectFold === null && empty($extraFolded)) {
            return;
        }

        $title = $projectFold !== null ? 'Project updated' : 'Profile updated';
        $details = $projectFold['note'] ?? null;
        $meta = [
            'source' => $source,
        ];
        if ($projectFold !== null) {
            $meta = array_merge($meta, $projectFold['meta']);
        }
        [$meta, $details] = self::mergeFoldedChanges($meta, $details, $extraFolded ?? []);

        if ($rider) {
            $meta['display_status'] = Riders::historyStatusLabel($rider);
            $meta['employment_status'] = $rider->status;
            $meta['rider_status_option'] = $rider->rider_status_option;
        }

        $eventType = $projectFold !== null ? 'project_change' : 'fleet_supervisor_change';
        if ($projectFold === null && ! empty($meta['fleet_supervisor_change'])) {
            $title = 'Fleet supervisor updated';
            $eventType = 'fleet_supervisor_change';
        } elseif ($projectFold !== null && ! empty($meta['fleet_supervisor_change'])) {
            $title = 'Project & fleet supervisor updated';
        }

        self::record(
            $riderId,
            $eventType,
            $title,
            $details,
            $meta,
            $effectiveDate,
            $branchId,
            self::contextFromBikeAndRider(
                $rider,
                $bike,
                $rider ? Riders::historyStatusLabel($rider) : null,
                $newCustomerId ?? $rider?->customer_id
            )
        );
    }

    /**
     * One history row for rider profile save when project and/or fleet supervisor change.
     */
    public static function profileSaveChanges(
        Riders $rider,
        ?string $prevCustomerId,
        ?string $newCustomerId,
        ?string $prevFleetSupervisor,
        ?string $newFleetSupervisor,
        ?string $effectiveDate = null,
        ?string $source = 'rider_profile',
        ?Bikes $bike = null
    ): void {
        $oldProjectName = $prevCustomerId ? optional(Customers::find($prevCustomerId))->name : null;
        $newProjectName = $newCustomerId ? optional(Customers::find($newCustomerId))->name : null;
        $projectFold = self::foldedProjectChange($prevCustomerId, $newCustomerId, $oldProjectName, $newProjectName);
        $fleetFold = self::foldedFleetSupervisorChange($prevFleetSupervisor, $newFleetSupervisor);

        if ($projectFold === null && $fleetFold === null) {
            return;
        }

        $effectiveDate = $effectiveDate ?: now()->toDateString();
        $bike = $bike ?? Bikes::where('rider_id', $rider->id)->first();

        if ($projectFold !== null) {
            self::projectChange(
                (int) $rider->id,
                $prevCustomerId,
                $newCustomerId,
                $oldProjectName,
                $newProjectName,
                $effectiveDate,
                $source,
                self::resolveBranchId($rider, $bike),
                $rider,
                $bike,
                $fleetFold !== null ? [$fleetFold] : null
            );
            if ($fleetFold !== null) {
                Riders::syncDisplayStatus($rider);
            }

            return;
        }

        self::fleetSupervisorChange(
            $rider,
            $prevFleetSupervisor,
            $newFleetSupervisor,
            $effectiveDate,
            $bike
        );
    }

    public static function profileFieldChange(
        Riders $rider,
        string $column,
        $previousValue,
        $newValue,
        ?string $categoryName = null,
        ?string $effectiveDate = null,
        ?string $source = 'view_card'
    ): void {
        if ((string) ($previousValue ?? '') === (string) ($newValue ?? '')) {
            return;
        }

        $fieldLabel = $categoryName ?: $column;
        $prevText = $previousValue !== null && $previousValue !== '' ? (string) $previousValue : '—';
        $newText = $newValue !== null && $newValue !== '' ? (string) $newValue : '—';
        $cleared = $newValue === null || $newValue === '';

        $snapshot = self::structuredHistorySnapshot($rider);
        $snapshot['meta']['column'] = $column;
        $snapshot['meta']['category'] = $categoryName;
        $snapshot['meta']['previous_value'] = $previousValue;
        $snapshot['meta']['new_value'] = $newValue;
        $snapshot['meta']['source'] = $source ?: 'view_card';

        self::record(
            (int) $rider->id,
            $cleared ? 'field_cleared' : 'field_change',
            $cleared ? ($fieldLabel . ' cleared') : ($fieldLabel . ': ' . $newText),
            $prevText . ' → ' . $newText,
            $snapshot['meta'],
            $effectiveDate ?: now()->toDateString(),
            self::resolveBranchId($rider),
            $snapshot['context']
        );
    }

    public static function fleetSupervisorChange(
        Riders $rider,
        ?string $oldSupervisor,
        ?string $newSupervisor,
        ?string $effectiveDate = null,
        ?Bikes $bike = null
    ): void {
        if ((string) $oldSupervisor === (string) $newSupervisor) {
            return;
        }

        $bike = $bike ?? Bikes::where('rider_id', $rider->id)->first();
        $effectiveDate = $effectiveDate ?: now()->toDateString();
        $details = trim('From: ' . ($oldSupervisor ?: '—') . ' → To: ' . ($newSupervisor ?: '—'));

        $snapshot = self::structuredHistorySnapshot($rider, $bike);
        $snapshot['context']['fleet_supervisor'] = $newSupervisor;
        $snapshot['meta']['previous_fleet_supervisor'] = $oldSupervisor;
        $snapshot['meta']['new_fleet_supervisor'] = $newSupervisor;
        $snapshot['meta']['source'] = 'rider_profile';

        self::record(
            (int) $rider->id,
            'fleet_supervisor_change',
            'Fleet supervisor updated',
            $details,
            $snapshot['meta'],
            $effectiveDate,
            self::resolveBranchId($rider, $bike),
            $snapshot['context']
        );

        Riders::syncDisplayStatus($rider);
    }

    /**
     * Snapshot rider fields that change during bike assign / return flows.
     */
    public static function riderSnapshot(Riders $rider): array
    {
        return [
            'status' => $rider->status,
            'display_status' => $rider->display_status,
            'rider_status' => $rider->rider_status,
            'rider_status_option' => $rider->rider_status_option,
            'designation' => $rider->designation,
            'customer_id' => $rider->customer_id,
            'emirate_hub' => $rider->emirate_hub,
            'fleet_supervisor' => $rider->fleet_supervisor,
        ];
    }

    /**
     * User-entered note for rider_histories.details (assign/return modal `note` field only).
     */
    public static function assignModalRiderHistoryNote(\Illuminate\Http\Request $request): ?string
    {
        if (!$request->exists('note')) {
            return null;
        }

        $note = $request->input('note');
        if ($note === null || !is_scalar($note)) {
            return null;
        }

        $note = trim((string) $note);

        return $note !== '' ? $note : null;
    }

    /**
     * @deprecated Use assignModalRiderHistoryNote() for assign/return modals.
     */
    public static function detailsFromBikeHistoryNotes(?string $notes): ?string
    {
        $notes = $notes !== null ? trim($notes) : '';

        return $notes !== '' ? $notes : null;
    }

    /**
     * Log employment / rider status changes from bike assign or return / profile cards.
     */
    public static function bikeAssignStatusChange(
        int $riderId,
        string $title,
        ?string $details,
        array $before,
        array $after,
        string $effectiveDate,
        string $source = 'bike_assign',
        ?int $branchId = null,
        array $extraMeta = [],
        ?string $historyStatus = null,
        ?Riders $rider = null,
        ?Bikes $bike = null,
        bool $force = false
    ): void {
        $prevEmployment = $before['status'] ?? null;
        $newEmployment = $after['status'] ?? null;
        $prevDisplay = trim((string) ($before['display_status'] ?? ''));
        $newDisplay = trim((string) ($after['display_status'] ?? ''));
        $prevOption = trim((string) ($before['rider_status_option'] ?? ''));
        $newOption = trim((string) ($after['rider_status_option'] ?? ''));
        $prevRiderStatus = $before['rider_status'] ?? null;
        $newRiderStatus = $after['rider_status'] ?? null;

        $statusUnchanged = (string) $prevEmployment === (string) $newEmployment
            && strcasecmp($prevDisplay, $newDisplay) === 0
            && strcasecmp($prevOption, $newOption) === 0;

        if ($statusUnchanged && ! $force) {
            return;
        }

        // history_status must be the rider display_status label, not warehouse jargon.
        $resolvedHistoryStatus = $newDisplay !== ''
            ? $newDisplay
            : (trim((string) ($historyStatus ?? '')) !== '' ? trim((string) $historyStatus) : null);

        $fromLabel = $prevDisplay !== ''
            ? $prevDisplay
            : ($prevEmployment !== null ? (string) General::RiderStatus($prevEmployment) : '');
        $toLabel = $newDisplay !== ''
            ? $newDisplay
            : ($newEmployment !== null ? (string) General::RiderStatus($newEmployment) : '');
        $changeSummary = ($fromLabel !== '' && $toLabel !== '')
            ? ('Changed from '.$fromLabel.' to '.$toLabel)
            : ($toLabel !== '' ? ('Set to '.$toLabel) : null);

        // Lead with readable status transition when it actually changed; otherwise keep folded notes only.
        $detailsText = $statusUnchanged
            ? ($details !== null && trim($details) !== '' ? trim($details) : null)
            : self::appendDetailNote($changeSummary, $details);

        $meta = array_merge([
            'previous_rider_status' => $prevRiderStatus,
            'new_rider_status' => $newRiderStatus,
            'previous_employment_status' => $prevEmployment,
            'new_employment_status' => $newEmployment,
            'previous_employment_label' => $prevEmployment !== null ? General::RiderStatus($prevEmployment) : null,
            'new_employment_label' => $newEmployment !== null ? General::RiderStatus($newEmployment) : null,
            'previous_display_status' => $prevDisplay !== '' ? $prevDisplay : null,
            'new_display_status' => $newDisplay !== '' ? $newDisplay : null,
            'display_status' => $newDisplay !== '' ? $newDisplay : null,
            'previous_rider_status_option' => $prevOption !== '' ? $prevOption : null,
            'new_rider_status_option' => $newOption !== '' ? $newOption : null,
            'rider_status_option' => $newOption !== '' ? $newOption : null,
            'previous_designation' => $before['designation'] ?? null,
            'new_designation' => $after['designation'] ?? null,
            'previous_customer_id' => $before['customer_id'] ?? null,
            'new_customer_id' => $after['customer_id'] ?? null,
            'source' => $source,
        ], $extraMeta);

        $context = self::contextFromBikeAndRider(
            $rider,
            $bike,
            $resolvedHistoryStatus,
            $after['customer_id'] ?? $rider?->customer_id
        );
        if ($resolvedHistoryStatus) {
            $context['history_status'] = $resolvedHistoryStatus;
        }
        if ($rider) {
            $context['fleet_supervisor'] = $rider->fleet_supervisor;
        }

        self::record($riderId, 'status_change', $title, $detailsText, $meta, $effectiveDate, $branchId, $context);

        if ($rider) {
            Riders::syncDisplayStatus($rider->fresh());
        }
    }

    /**
     * @deprecated SIM assign/return history lives in sim_histories (Rider SIM History tab).
     * Kept as no-ops so callers remain safe without writing orphan rider_histories rows.
     */
    public static function simAssigned(Riders $rider, Sims $sim, ?string $noteDate = null, ?string $notes = null): void
    {
        // Intentionally no-op: avoid duplicate/orphan rider_histories rows.
    }

    /**
     * @deprecated SIM assign/return history lives in sim_histories (Rider SIM History tab).
     * Kept as no-ops so callers remain safe without writing orphan rider_histories rows.
     */
    public static function simReturned(Riders $rider, Sims $sim, ?string $returnDate = null, ?string $notes = null): void
    {
        // Intentionally no-op: avoid duplicate/orphan rider_histories rows.
    }
}
