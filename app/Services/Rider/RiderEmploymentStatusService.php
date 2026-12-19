<?php

namespace App\Services\Rider;

use App\Models\Bikes;
use App\Models\Riders;
use App\Services\RiderHistoryLogger;
use Illuminate\Support\Facades\Schema;

/**
 * Canonical writer for riders.status + display_status + rider_status_option (profile card id).
 *
 * Travel Ban is a display_status overlay and is never stored in rider_status_option.
 * Absconder and other employment cards are mutually exclusive primary options.
 */
class RiderEmploymentStatusService
{
    public const CARD_ACTIVE = 'active';

    public const CARD_CANCEL = 'cancel';

    public const CARD_LEARNER_LICENSE = 'learner_license';

    public const CARD_TRAVEL_BAN = 'travel_ban';

    public const CARD_VACATION = 'vacation';

    public const CARD_ACCIDENT = 'accident';

    public const CARD_ABSCONDER = 'absconder';

    /** @var list<string> */
    public const PROFILE_CARD_IDS = [
        self::CARD_ACTIVE,
        self::CARD_CANCEL,
        self::CARD_LEARNER_LICENSE,
        self::CARD_TRAVEL_BAN,
        self::CARD_VACATION,
        self::CARD_ACCIDENT,
        self::CARD_ABSCONDER,
    ];

    /** Primary (mutually exclusive) employment cards — excludes Travel Ban overlay. */
    /** @var list<string> */
    public const PRIMARY_CARD_IDS = [
        self::CARD_ACTIVE,
        self::CARD_CANCEL,
        self::CARD_LEARNER_LICENSE,
        self::CARD_VACATION,
        self::CARD_ACCIDENT,
        self::CARD_ABSCONDER,
    ];

    public const DISPLAY_ACTIVE = 'active';

    public const DISPLAY_INACTIVE = 'inactive';

    public const DISPLAY_RETURN = 'return';

    public const DISPLAY_VACATION = 'vacation';

    public const DISPLAY_ABSCONDER = 'Absconder';

    public const DISPLAY_ABSCONDED = 'Absconded';

    public const DISPLAY_ACCIDENT = 'accident';

    public const DISPLAY_VISA_CANCELED = 'Visa Canceled';

    public const DISPLAY_LEARNER_LICENSE = 'Learner License';

    public const DISPLAY_TRAVEL_BAN = 'Travel Ban';

    public const STATUS_ACTIVE = 1;

    public const STATUS_INACTIVE = 3;

    public const STATUS_VACATION = 4;

    public const STATUS_ABSCONDED = 5;

    /** @var list<string> */
    public const ACTIVE_DESIGNATIONS = ['Rider', 'Driver', 'Cyclist', 'Walker'];

    /**
     * Apply employment fields on a rider model (does not save).
     *
     * @param  array{status?: int|null, display_status?: string|null, rider_status_option?: string|null, customer_id?: mixed, designation?: string|null, clear_customer?: bool, clear_designation?: bool}  $fields
     */
    public static function applyFields(Riders $rider, array $fields): void
    {
        if (array_key_exists('status', $fields)) {
            $rider->status = $fields['status'];
        }
        if (array_key_exists('display_status', $fields) && Schema::hasColumn('riders', 'display_status')) {
            $rider->display_status = self::normalizeDisplayStatusLabel(trim((string) ($fields['display_status'] ?? '')));
        }
        if (array_key_exists('rider_status_option', $fields) && Schema::hasColumn('riders', 'rider_status_option')) {
            $rider->rider_status_option = $fields['rider_status_option'];
        }
        if (! empty($fields['clear_customer'])) {
            $rider->customer_id = null;
        } elseif (array_key_exists('customer_id', $fields)) {
            $rider->customer_id = $fields['customer_id'];
        }
        if (! empty($fields['clear_designation'])) {
            $rider->designation = null;
        } elseif (array_key_exists('designation', $fields)) {
            $rider->designation = $fields['designation'];
        }
    }

    /**
     * @param  array{status?: int|null, display_status?: string|null, rider_status_option?: string|null, customer_id?: mixed, designation?: string|null, clear_customer?: bool, clear_designation?: bool}  $fields
     */
    public static function applyAndSave(Riders $rider, array $fields, bool $quietly = false): Riders
    {
        self::applyFields($rider, $fields);
        if ($quietly) {
            $rider->saveQuietly();
        } else {
            $rider->save();
        }

        return $rider->fresh() ?? $rider;
    }

    public static function isTravelBanOverlay(?string $displayStatus): bool
    {
        return strcasecmp(trim((string) ($displayStatus ?? '')), self::DISPLAY_TRAVEL_BAN) === 0;
    }

    public static function isTravelBanOverlayOn(Riders $rider): bool
    {
        return self::isTravelBanOverlay($rider->display_status ?? null);
    }

    /**
     * Restore display_status from primary option, or infer from bike assignment.
     */
    public static function displayStatusForPrimaryOption(?string $option, Riders $rider): string
    {
        $option = trim((string) ($option ?? ''));
        if ($option !== '' && in_array($option, self::PRIMARY_CARD_IDS, true)) {
            return self::displayLabelForCardId($option);
        }

        return self::hasAssignedBike($rider) ? self::DISPLAY_ACTIVE : self::DISPLAY_INACTIVE;
    }

    /**
     * Travel Ban ON/OFF — only touches display_status.
     *
     * @return array{display_status: string}
     */
    public static function fieldsForTravelBanToggle(bool $turningOn, Riders $rider): array
    {
        if ($turningOn) {
            return [
                'display_status' => self::DISPLAY_TRAVEL_BAN,
            ];
        }

        return [
            'display_status' => self::displayStatusForPrimaryOption(
                $rider->rider_status_option ?? null,
                $rider
            ),
        ];
    }

    /**
     * Keep Travel Ban display when overlay is already on.
     *
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    public static function preserveTravelBanDisplay(array $fields, Riders $rider): array
    {
        if (self::isTravelBanOverlayOn($rider)) {
            $fields['display_status'] = self::DISPLAY_TRAVEL_BAN;
        }

        return $fields;
    }

    /**
     * Whether a profile card can be toggled (Travel Ban ignores bike lock).
     */
    public static function profileCardInteractive(Riders $rider, string $cardId): bool
    {
        if ($cardId === self::CARD_TRAVEL_BAN) {
            return true;
        }

        return ! self::profileCardsLocked($rider);
    }

    /**
     * Map bike-return warehouse action to the same status / display_status / rider_status_option
     * as the matching profile card (Vacation, Accident, Absconder).
     * Does not clear customer_id or designation when setting inactive (status 3).
     * Travel Ban overlay preserve is applied later in resolveBikeReturnFields().
     *
     * @return array{status: int, display_status: string, rider_status_option: null|string}
     */
    public static function fieldsForBikeReturnWarehouse(string $warehouse): array
    {
        $inactiveClear = [
            'status' => self::STATUS_INACTIVE,
            'display_status' => self::DISPLAY_INACTIVE,
            'rider_status_option' => null,
        ];

        return match ($warehouse) {
            // Same fields as profile cards CARD_VACATION / CARD_ACCIDENT / CARD_ABSCONDER.
            'Vacation' => self::fieldsForProfileCard(self::CARD_VACATION, true),
            'Accident' => self::fieldsForProfileCard(self::CARD_ACCIDENT, true),
            'Absconded' => self::fieldsForProfileCard(self::CARD_ABSCONDER, true),
            'Return', 'Theft', 'Total Loss', 'Impound' => $inactiveClear,
            default => $inactiveClear,
        };
    }

    /**
     * Resolve rider fields for a bike-return warehouse action (includes abscond recovery).
     *
     * @return array{fields: array<string, mixed>, recovery: bool, previous_warehouse: ?string}
     */
    public static function resolveBikeReturnFields(string $warehouse, ?string $previousBikeWarehouse = null, ?Riders $rider = null): array
    {
        $previous = trim((string) ($previousBikeWarehouse ?? ''));
        $isRecovery = $warehouse === 'Return' && strcasecmp($previous, 'Absconded') === 0;

        if ($isRecovery) {
            $fields = [
                'status' => self::STATUS_INACTIVE,
                'display_status' => self::DISPLAY_RETURN,
                'rider_status_option' => null,
            ];
        } else {
            $fields = self::fieldsForBikeReturnWarehouse($warehouse);
        }

        if ($rider !== null) {
            $fields = self::preserveTravelBanDisplay($fields, $rider);
        }

        return [
            'fields' => $fields,
            'recovery' => $isRecovery,
            'previous_warehouse' => $isRecovery
                ? 'Absconded'
                : ($previous !== '' ? $previous : null),
        ];
    }

    /**
     * Apply bike-return warehouse status fields and save.
     *
     * @return array{rider: Riders, recovery: bool, previous_warehouse: ?string}
     */
    public static function applyBikeReturnStatus(Riders $rider, string $warehouse, ?string $previousBikeWarehouse = null): array
    {
        $resolved = self::resolveBikeReturnFields($warehouse, $previousBikeWarehouse, $rider);
        $rider = self::applyAndSave($rider, $resolved['fields']);

        return [
            'rider' => $rider,
            'recovery' => (bool) $resolved['recovery'],
            'previous_warehouse' => $resolved['previous_warehouse'],
        ];
    }

    /**
     * @return array{status: int, display_status: string, rider_status_option: string}
     */
    public static function fieldsForBikeAssign(?Riders $rider = null): array
    {
        $fields = [
            'status' => self::STATUS_ACTIVE,
            'display_status' => self::DISPLAY_ACTIVE,
            'rider_status_option' => self::CARD_ACTIVE,
        ];

        if ($rider !== null) {
            $fields = self::preserveTravelBanDisplay($fields, $rider);
        }

        return $fields;
    }

    public static function displayLabelForCardId(string $cardId): string
    {
        return match ($cardId) {
            self::CARD_ACTIVE => self::DISPLAY_ACTIVE,
            self::CARD_CANCEL => self::DISPLAY_VISA_CANCELED,
            self::CARD_LEARNER_LICENSE => self::DISPLAY_LEARNER_LICENSE,
            self::CARD_TRAVEL_BAN => self::DISPLAY_TRAVEL_BAN,
            self::CARD_VACATION => self::DISPLAY_VACATION,
            self::CARD_ACCIDENT => self::DISPLAY_ACCIDENT,
            self::CARD_ABSCONDER => self::DISPLAY_ABSCONDER,
            default => $cardId,
        };
    }

    /**
     * Profile card status maps. Travel Ban is overlay-only; primary inactive paths keep customer/designation.
     *
     * @return array<string, mixed>
     */
    public static function fieldsForProfileCard(
        string $cardId,
        bool $turningOn,
        ?string $designation = null,
        mixed $customerId = null,
        ?Riders $rider = null
    ): array {
        if (! in_array($cardId, self::PROFILE_CARD_IDS, true)) {
            throw new \InvalidArgumentException('Unknown profile card id: '.$cardId);
        }

        if ($cardId === self::CARD_TRAVEL_BAN) {
            if ($rider === null) {
                throw new \InvalidArgumentException('Rider is required for Travel Ban toggle.');
            }

            return self::fieldsForTravelBanToggle($turningOn, $rider);
        }

        if (! $turningOn) {
            $fields = [
                'status' => self::STATUS_INACTIVE,
                'display_status' => self::DISPLAY_INACTIVE,
                'rider_status_option' => null,
            ];

            return $rider !== null ? self::preserveTravelBanDisplay($fields, $rider) : $fields;
        }

        $fields = match ($cardId) {
            self::CARD_CANCEL => [
                'status' => self::STATUS_INACTIVE,
                'display_status' => self::DISPLAY_VISA_CANCELED,
                'rider_status_option' => self::CARD_CANCEL,
            ],
            self::CARD_LEARNER_LICENSE => [
                'status' => self::STATUS_INACTIVE,
                'display_status' => self::DISPLAY_LEARNER_LICENSE,
                'rider_status_option' => self::CARD_LEARNER_LICENSE,
            ],
            self::CARD_VACATION => [
                'status' => self::STATUS_INACTIVE,
                'display_status' => self::DISPLAY_VACATION,
                'rider_status_option' => self::CARD_VACATION,
            ],
            self::CARD_ACCIDENT => [
                'status' => self::STATUS_INACTIVE,
                'display_status' => self::DISPLAY_ACCIDENT,
                'rider_status_option' => self::CARD_ACCIDENT,
            ],
            self::CARD_ABSCONDER => [
                'status' => self::STATUS_ABSCONDED,
                'display_status' => self::DISPLAY_ABSCONDER,
                'rider_status_option' => self::CARD_ABSCONDER,
            ],
            self::CARD_ACTIVE => [
                'status' => self::STATUS_ACTIVE,
                'display_status' => self::DISPLAY_ACTIVE,
                'rider_status_option' => self::CARD_ACTIVE,
                'customer_id' => $customerId,
                'designation' => $designation,
            ],
            default => throw new \InvalidArgumentException('Unknown profile card id: '.$cardId),
        };

        return $rider !== null ? self::preserveTravelBanDisplay($fields, $rider) : $fields;
    }

    public static function hasAssignedBike(Riders $rider): bool
    {
        return Bikes::query()
            ->where('rider_id', $rider->id)
            ->exists();
    }

    /**
     * Primary employment cards are read-only while a bike is assigned (Travel Ban stays interactive).
     */
    public static function profileCardsLocked(Riders $rider): bool
    {
        return self::hasAssignedBike($rider);
    }

    /**
     * Which fixed profile cards are visible for this rider.
     *
     * @return list<string>
     */
    public static function visibleCardIds(Riders $rider): array
    {
        $hasBike = self::hasAssignedBike($rider);
        $status = (int) ($rider->status ?? 0);

        // Absconded with bike still linked: Absconder (locked primary) + Travel Ban.
        if ($status === self::STATUS_ABSCONDED && $hasBike) {
            return [
                self::CARD_ABSCONDER,
                self::CARD_TRAVEL_BAN,
            ];
        }

        // Active (with or without bike): primary cards + Travel Ban.
        // With bike the primary cards render locked/read-only; Travel Ban stays toggleable.
        if ($status === self::STATUS_ACTIVE) {
            return [
                self::CARD_ACTIVE,
                self::CARD_CANCEL,
                self::CARD_ABSCONDER,
                self::CARD_TRAVEL_BAN,
                self::CARD_VACATION,
                self::CARD_ACCIDENT,
            ];
        }

        // Inactive / other non-active without bike.
        if (! $hasBike) {
            return [
                self::CARD_ACTIVE,
                self::CARD_CANCEL,
                self::CARD_LEARNER_LICENSE,
                self::CARD_ABSCONDER,
                self::CARD_TRAVEL_BAN,
                self::CARD_VACATION,
                self::CARD_ACCIDENT,
            ];
        }

        // Bike assigned but not active/absconded: still show Travel Ban.
        return [self::CARD_TRAVEL_BAN];
    }

    /**
     * @return array{label: string, badge: string}
     */
    public static function displayBadge(?string $displayStatus, $employmentStatus = null): array
    {
        $label = self::normalizeDisplayStatusLabel(trim((string) ($displayStatus ?? '')));
        if ($label !== '') {
            $lower = strtolower($label);
            $badge = match (true) {
                in_array($lower, ['active'], true) => 'bg-label-success',
                in_array($lower, ['absconder', 'absconded'], true) || str_contains($lower, 'abscond') => 'bg-label-danger',
                in_array($lower, ['vacation'], true) => 'bg-label-warning',
                in_array($lower, ['return', 'accident', 'visa canceled', 'learner license', 'travel ban', 'inactive'], true)
                    || str_contains($lower, 'cancel') => 'bg-label-secondary',
                default => 'bg-label-info',
            };

            return ['label' => $label, 'badge' => $badge];
        }

        return Riders::employmentStatusDisplay($employmentStatus);
    }

    /**
     * Legacy rows stored "Employment · Option" (e.g. "Absconded · Absconded", "Inactive · Cancel").
     * Collapse duplicate / synonym parts so badges show a single clear status.
     * Also canonicalizes casing (vacation / Vacation → Vacation) so filters don't double-count.
     */
    public static function normalizeDisplayStatusLabel(string $label): string
    {
        $label = trim($label);
        if ($label === '') {
            return '';
        }

        // Split on middle-dot / pipe / slash compounds from older writers.
        $parts = preg_split('/\s*[·|\/]\s*/u', $label) ?: [$label];
        $normalized = [];
        $seen = [];

        foreach ($parts as $part) {
            $part = self::canonicalizeKnownStatusLabel(trim((string) $part));
            if ($part === '') {
                continue;
            }

            $key = strtolower($part);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $normalized[] = $part;
        }

        if ($normalized === []) {
            return '';
        }

        // Single Absconder is enough; don't keep Absconder · Travel Ban style unless distinct.
        return implode(' · ', $normalized);
    }

    /**
     * Map known status strings onto one Title-Case label (case-insensitive).
     */
    public static function canonicalizeKnownStatusLabel(string $label): string
    {
        $label = trim($label);
        if ($label === '') {
            return '';
        }

        $key = strtolower($label);

        return match ($key) {
            'active' => 'Active',
            'inactive' => 'Inactive',
            'vacation' => 'Vacation',
            'accident' => 'Accident',
            'absconder', 'absconded' => self::DISPLAY_ABSCONDER,
            'visa canceled', 'visa cancelled' => self::DISPLAY_VISA_CANCELED,
            'learner license', 'learner licence' => self::DISPLAY_LEARNER_LICENSE,
            'travel ban' => self::DISPLAY_TRAVEL_BAN,
            'return' => 'Return',
            'cancel', 'cancelled', 'canceled' => 'Cancel',
            default => $label,
        };
    }

    public static function logStatusChange(
        Riders $rider,
        array $before,
        string $title,
        ?string $details = null,
        ?string $effectiveDate = null,
        ?Bikes $bike = null,
        string $source = 'rider_profile',
        array $extraMeta = []
    ): void {
        $after = RiderHistoryLogger::riderSnapshot($rider);
        RiderHistoryLogger::bikeAssignStatusChange(
            (int) $rider->id,
            $title,
            $details,
            $before,
            $after,
            $effectiveDate ?: now()->toDateString(),
            $source,
            RiderHistoryLogger::resolveBranchId($rider, $bike),
            $extraMeta,
            $rider->display_status,
            $rider,
            $bike
        );
    }
}
