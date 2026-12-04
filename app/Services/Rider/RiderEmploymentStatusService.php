<?php

namespace App\Services\Rider;

use App\Models\Bikes;
use App\Models\Riders;
use App\Services\RiderHistoryLogger;
use Illuminate\Support\Facades\Schema;

/**
 * Canonical writer for riders.status + display_status + rider_status_option (profile card id).
 */
class RiderEmploymentStatusService
{
    public const CARD_ACTIVE = 'active';

    public const CARD_CANCEL = 'cancel';

    public const CARD_LEARNER_LICENSE = 'learner_license';

    public const CARD_TRAVEL_BAN = 'travel_ban';

    public const CARD_VACATION = 'vacation';

    public const CARD_ACCIDENT = 'accident';

    /** @var list<string> */
    public const PROFILE_CARD_IDS = [
        self::CARD_ACTIVE,
        self::CARD_CANCEL,
        self::CARD_LEARNER_LICENSE,
        self::CARD_TRAVEL_BAN,
        self::CARD_VACATION,
        self::CARD_ACCIDENT,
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
            $rider->display_status = $fields['display_status'];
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

    /**
     * Map bike-return warehouse action to status + display_status (+ clear card id).
     *
     * @return array{status: int, display_status: string, rider_status_option: null|string, clear_customer?: bool, clear_designation?: bool}
     */
    public static function fieldsForBikeReturnWarehouse(string $warehouse): array
    {
        $base = [
            'rider_status_option' => null,
        ];

        return match ($warehouse) {
            'Vacation' => [
                'status' => self::STATUS_INACTIVE,
                'display_status' => self::DISPLAY_VACATION,
                'rider_status_option' => self::CARD_VACATION,
                'clear_customer' => true,
                'clear_designation' => true,
            ],
            'Absconded' => $base + [
                'status' => self::STATUS_ABSCONDED,
                'display_status' => self::DISPLAY_ABSCONDED,
            ],
            'Accident' => [
                'status' => self::STATUS_INACTIVE,
                'display_status' => self::DISPLAY_ACCIDENT,
                'rider_status_option' => self::CARD_ACCIDENT,
                'clear_customer' => true,
                'clear_designation' => true,
            ],
            'Return' => $base + [
                'status' => self::STATUS_INACTIVE,
                'display_status' => self::DISPLAY_INACTIVE,
                'clear_customer' => true,
                'clear_designation' => true,
            ],
            'Theft', 'Total Loss', 'Impound' => $base + [
                'status' => self::STATUS_INACTIVE,
                'display_status' => self::DISPLAY_INACTIVE,
            ],
            default => $base + [
                'status' => self::STATUS_INACTIVE,
                'display_status' => self::DISPLAY_INACTIVE,
            ],
        };
    }

    /**
     * Resolve rider fields for a bike-return warehouse action (includes abscond recovery).
     *
     * @return array{fields: array<string, mixed>, recovery: bool, previous_warehouse: ?string}
     */
    public static function resolveBikeReturnFields(string $warehouse, ?string $previousBikeWarehouse = null): array
    {
        $previous = trim((string) ($previousBikeWarehouse ?? ''));
        $isRecovery = $warehouse === 'Return' && strcasecmp($previous, 'Absconded') === 0;

        if ($isRecovery) {
            return [
                'fields' => [
                    'status' => self::STATUS_INACTIVE,
                    'display_status' => self::DISPLAY_RETURN,
                    'rider_status_option' => null,
                    'clear_customer' => true,
                    'clear_designation' => true,
                ],
                'recovery' => true,
                'previous_warehouse' => 'Absconded',
            ];
        }

        return [
            'fields' => self::fieldsForBikeReturnWarehouse($warehouse),
            'recovery' => false,
            'previous_warehouse' => $previous !== '' ? $previous : null,
        ];
    }

    /**
     * Apply bike-return warehouse status fields and save.
     *
     * @return array{rider: Riders, recovery: bool, previous_warehouse: ?string}
     */
    public static function applyBikeReturnStatus(Riders $rider, string $warehouse, ?string $previousBikeWarehouse = null): array
    {
        $resolved = self::resolveBikeReturnFields($warehouse, $previousBikeWarehouse);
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
    public static function fieldsForBikeAssign(): array
    {
        return [
            'status' => self::STATUS_ACTIVE,
            'display_status' => self::DISPLAY_ACTIVE,
            'rider_status_option' => self::CARD_ACTIVE,
        ];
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
            default => $cardId,
        };
    }

    /**
     * @return array{status: int, display_status: string, rider_status_option: string|null, clear_customer: bool, clear_designation: bool}|array{status: int, display_status: string, rider_status_option: string, customer_id: mixed, designation: string}
     */
    public static function fieldsForProfileCard(string $cardId, bool $turningOn, ?string $designation = null, mixed $customerId = null): array
    {
        if (! in_array($cardId, self::PROFILE_CARD_IDS, true)) {
            throw new \InvalidArgumentException('Unknown profile card id: '.$cardId);
        }

        if (! $turningOn) {
            return [
                'status' => self::STATUS_INACTIVE,
                'display_status' => self::DISPLAY_INACTIVE,
                'rider_status_option' => null,
                'clear_customer' => true,
                'clear_designation' => true,
            ];
        }

        return match ($cardId) {
            self::CARD_CANCEL => [
                'status' => self::STATUS_INACTIVE,
                'display_status' => self::DISPLAY_VISA_CANCELED,
                'rider_status_option' => self::CARD_CANCEL,
                'clear_customer' => true,
                'clear_designation' => true,
            ],
            self::CARD_LEARNER_LICENSE => [
                'status' => self::STATUS_INACTIVE,
                'display_status' => self::DISPLAY_LEARNER_LICENSE,
                'rider_status_option' => self::CARD_LEARNER_LICENSE,
                'clear_customer' => true,
                'clear_designation' => true,
            ],
            self::CARD_TRAVEL_BAN => [
                'status' => self::STATUS_INACTIVE,
                'display_status' => self::DISPLAY_TRAVEL_BAN,
                'rider_status_option' => self::CARD_TRAVEL_BAN,
                'clear_customer' => true,
                'clear_designation' => true,
            ],
            self::CARD_VACATION => [
                'status' => self::STATUS_INACTIVE,
                'display_status' => self::DISPLAY_VACATION,
                'rider_status_option' => self::CARD_VACATION,
                'clear_customer' => true,
                'clear_designation' => true,
            ],
            self::CARD_ACCIDENT => [
                'status' => self::STATUS_INACTIVE,
                'display_status' => self::DISPLAY_ACCIDENT,
                'rider_status_option' => self::CARD_ACCIDENT,
                'clear_customer' => true,
                'clear_designation' => true,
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
    }

    public static function hasAssignedBike(Riders $rider): bool
    {
        return Bikes::query()
            ->where('rider_id', $rider->id)
            ->exists();
    }

    /**
     * Profile employment cards are read-only while a bike is assigned.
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

        // Absconded with bike still linked: no cards.
        if ($status === self::STATUS_ABSCONDED && $hasBike) {
            return [];
        }

        // Active (with or without bike): Active, Cancel, Travel Ban, Vacation, Accident.
        // With bike the cards render locked/read-only in the profile UI.
        if ($status === self::STATUS_ACTIVE) {
            return [
                self::CARD_ACTIVE,
                self::CARD_CANCEL,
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
                self::CARD_TRAVEL_BAN,
                self::CARD_VACATION,
                self::CARD_ACCIDENT,
            ];
        }

        return [];
    }

    /**
     * @return array{label: string, badge: string}
     */
    public static function displayBadge(?string $displayStatus, $employmentStatus = null): array
    {
        $label = trim((string) ($displayStatus ?? ''));
        if ($label !== '') {
            $lower = strtolower($label);
            $badge = match (true) {
                in_array($lower, ['active'], true) => 'bg-label-success',
                in_array($lower, ['absconder', 'absconded'], true) => 'bg-label-danger',
                in_array($lower, ['vacation'], true) => 'bg-label-warning',
                in_array($lower, ['return', 'accident', 'visa canceled', 'learner license', 'travel ban', 'inactive'], true) => 'bg-label-secondary',
                default => 'bg-label-info',
            };

            return ['label' => $label, 'badge' => $badge];
        }

        return Riders::employmentStatusDisplay($employmentStatus);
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
