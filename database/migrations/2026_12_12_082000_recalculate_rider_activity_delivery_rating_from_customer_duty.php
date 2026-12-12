<?php

use App\Models\Customers;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Recalculate rider_activities.delivery_rating (Valid Day) using each rider's
 * project Orders / Hours / Both|Either settings. Off only when both metrics are 0.
 *
 * Stored values: Yes (Valid), No (Invalid), - (Off).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rider_activities')
            || ! Schema::hasColumn('rider_activities', 'delivery_rating')
            || ! Schema::hasTable('riders')) {
            return;
        }

        $customersById = Schema::hasTable('customers')
            ? Customers::query()->get()->keyBy('id')
            : collect();

        $riderCustomerIds = DB::table('riders')
            ->pluck('customer_id', 'id');

        $now = now();

        DB::table('rider_activities')
            ->orderBy('id')
            ->select(['id', 'rider_id', 'login_hr', 'delivered_orders', 'delivery_rating'])
            ->chunkById(500, function ($rows) use ($customersById, $riderCustomerIds, $now) {
                foreach ($rows as $row) {
                    $customerId = $riderCustomerIds[$row->rider_id] ?? null;
                    $customer = $customerId ? ($customersById->get((int) $customerId) ?: null) : null;
                    $hours = (float) ($row->login_hr ?? 0);
                    $orders = (float) ($row->delivered_orders ?? 0);
                    $rating = Customers::deliveryRatingValue($customer, $hours, $orders);

                    if ((string) ($row->delivery_rating ?? '') === $rating) {
                        continue;
                    }

                    DB::table('rider_activities')
                        ->where('id', $row->id)
                        ->update([
                            'delivery_rating' => $rating,
                            'updated_at' => $now,
                        ]);
                }
            });
    }

    public function down(): void
    {
        // Previous delivery_rating values are not recoverable.
    }
};
