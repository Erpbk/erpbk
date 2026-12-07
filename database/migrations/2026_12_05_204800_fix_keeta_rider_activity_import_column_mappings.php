<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rider_activity_import_settings')) {
            return;
        }

        $rows = DB::table('rider_activity_import_settings')
            ->where('import_type', 'rider')
            ->where('customer_id', 1)
            ->get(['id', 'column_mappings', 'required_fields']);

        foreach ($rows as $row) {
            $mappings = json_decode((string) $row->column_mappings, true);
            if (! is_array($mappings)) {
                $mappings = [];
            }

            $order = [];
            if (isset($mappings['__order']) && is_array($mappings['__order'])) {
                $order = array_values(array_map('strval', $mappings['__order']));
                unset($mappings['__order']);
            }

            // Keeta rider activity sheet indexes (0-based).
            $mappings['date'] = 0;
            $mappings['rider_id'] = 1;
            $mappings['payout_type'] = 6;
            $mappings['on_shift'] = 8; // I Shift_On-Shift?
            $mappings['delivery_rating'] = 9; // J Shift_Valid Day?
            $mappings['login_hr'] = 11; // L Shift_Valid Online Time
            $mappings['delivered_orders'] = 15; // P Delivered tasks
            $mappings['cancelled_orders'] = 17; // R Cancelled Tasks
            $mappings['rejected_orders'] = 18; // S Rejected orders
            $mappings['ontime_orders_percentage'] = 24; // Y over 55min %
            unset($mappings['currently_on_shift'], $mappings['online_status']);

            $preferred = [
                'date',
                'rider_id',
                'payout_type',
                'on_shift',
                'delivery_rating',
                'login_hr',
                'delivered_orders',
                'cancelled_orders',
                'rejected_orders',
                'ontime_orders_percentage',
            ];

            $orderedKeys = [];
            foreach (array_merge($preferred, $order, array_keys($mappings)) as $field) {
                $field = (string) $field;
                if (array_key_exists($field, $mappings) && ! in_array($field, $orderedKeys, true)) {
                    $orderedKeys[] = $field;
                }
            }

            $ordered = [];
            foreach ($orderedKeys as $field) {
                $ordered[$field] = (int) $mappings[$field];
            }
            $ordered['__order'] = $orderedKeys;

            $required = json_decode((string) $row->required_fields, true);
            if (! is_array($required)) {
                $required = [];
            }
            foreach ($orderedKeys as $field) {
                if (! array_key_exists($field, $required)) {
                    $required[$field] = in_array($field, ['date', 'rider_id'], true);
                }
            }

            DB::table('rider_activity_import_settings')
                ->where('id', $row->id)
                ->update([
                    'column_mappings' => json_encode($ordered),
                    'required_fields' => json_encode($required),
                    'header_rows_to_skip' => 1,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Non-reversible mapping correction.
    }
};
