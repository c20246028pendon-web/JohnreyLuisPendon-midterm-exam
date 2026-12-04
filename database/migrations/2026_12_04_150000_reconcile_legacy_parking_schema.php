<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->reconcileDrivers();
        $this->reconcilePayments();
        $this->reconcileTickets();
    }

    public function down(): void
    {
        throw new \LogicException('This data-preserving schema reconciliation cannot be rolled back safely.');
    }

    private function reconcileDrivers(): void
    {
        if (! Schema::hasTable('drivers')) {
            return;
        }

        $missingVehiclePlate = ! Schema::hasColumn('drivers', 'vehicle_plate');
        $missingPhoneNumber = ! Schema::hasColumn('drivers', 'phone_number');
        $missingEmail = ! Schema::hasColumn('drivers', 'email');

        if ($missingVehiclePlate || $missingPhoneNumber || $missingEmail) {
            Schema::table('drivers', function (Blueprint $table) use ($missingVehiclePlate, $missingPhoneNumber, $missingEmail): void {
                if ($missingVehiclePlate) {
                    $table->string('vehicle_plate', 30)->nullable();
                }

                if ($missingPhoneNumber) {
                    $table->string('phone_number')->nullable();
                }

                if ($missingEmail) {
                    $table->string('email')->nullable();
                }
            });
        }

        if (Schema::hasTable('parking_tickets') && Schema::hasColumn('parking_tickets', 'vehicle_plate')) {
            $this->backfillDriverPlates();
        }

        DB::table('drivers')
            ->where('vehicle_plate', '')
            ->update(['vehicle_plate' => null]);

        if (! Schema::hasIndex('drivers', ['vehicle_plate'], 'unique')) {
            if ($this->hasDuplicateDriverPlates()) {
                throw new \RuntimeException('Cannot add the unique driver vehicle plate index because duplicate plates already exist.');
            }

            Schema::table('drivers', function (Blueprint $table): void {
                $table->unique('vehicle_plate');
            });
        }
    }

    private function backfillDriverPlates(): void
    {
        $driverIds = DB::table('parking_tickets')
            ->whereNotNull('vehicle_plate')
            ->whereRaw("TRIM(vehicle_plate) <> ''")
            ->distinct()
            ->orderBy('driver_id')
            ->pluck('driver_id');

        foreach ($driverIds as $driverId) {
            if (! DB::table('drivers')->where('id', $driverId)->whereNull('vehicle_plate')->exists()) {
                continue;
            }

            $plate = DB::table('parking_tickets')
                ->where('driver_id', $driverId)
                ->whereNotNull('vehicle_plate')
                ->whereRaw("TRIM(vehicle_plate) <> ''")
                ->orderByDesc('id')
                ->value('vehicle_plate');

            $plate = strtoupper(trim((string) $plate));

            if ($plate === '') {
                continue;
            }

            $sharedByAnotherDriver = DB::table('parking_tickets')
                ->where('driver_id', '<>', $driverId)
                ->whereRaw('UPPER(TRIM(vehicle_plate)) = ?', [$plate])
                ->exists();

            $alreadyAssigned = DB::table('drivers')
                ->where('id', '<>', $driverId)
                ->whereRaw('UPPER(TRIM(vehicle_plate)) = ?', [$plate])
                ->exists();

            if (! $sharedByAnotherDriver && ! $alreadyAssigned) {
                DB::table('drivers')
                    ->where('id', $driverId)
                    ->whereNull('vehicle_plate')
                    ->update(['vehicle_plate' => $plate]);
            }
        }
    }

    private function hasDuplicateDriverPlates(): bool
    {
        return DB::table('drivers')
            ->whereNotNull('vehicle_plate')
            ->whereRaw("TRIM(vehicle_plate) <> ''")
            ->selectRaw('UPPER(TRIM(vehicle_plate)) as normalized_plate')
            ->groupBy('normalized_plate')
            ->havingRaw('COUNT(*) > 1')
            ->exists();
    }

    private function reconcilePayments(): void
    {
        if (! Schema::hasTable('payments')) {
            return;
        }

        $hasLegacyTicketId = Schema::hasColumn('payments', 'ticket_id');
        $hasCurrentTicketId = Schema::hasColumn('payments', 'parking_ticket_id');

        if ($hasLegacyTicketId && $hasCurrentTicketId) {
            throw new \RuntimeException('Both legacy and current payment ticket columns exist; reconcile them before migrating.');
        }

        if ($hasLegacyTicketId) {
            Schema::table('payments', function (Blueprint $table): void {
                $table->renameColumn('ticket_id', 'parking_ticket_id');
            });
        }

        $paymentMethod = collect(Schema::getColumns('payments'))
            ->firstWhere('name', 'payment_method');

        if ($paymentMethod !== null && ! $paymentMethod['nullable']) {
            Schema::table('payments', function (Blueprint $table): void {
                $table->string('payment_method')->nullable()->change();
            });
        }
    }

    private function reconcileTickets(): void
    {
        if (! Schema::hasTable('parking_tickets')) {
            return;
        }

        $vehiclePlate = collect(Schema::getColumns('parking_tickets'))
            ->firstWhere('name', 'vehicle_plate');

        if ($vehiclePlate !== null && ! $vehiclePlate['nullable']) {
            Schema::table('parking_tickets', function (Blueprint $table): void {
                $table->string('vehicle_plate', 30)->nullable()->change();
            });
        }

        if (Schema::hasColumn('parking_tickets', 'total_hours')
            && Schema::getColumnType('parking_tickets', 'total_hours') !== 'decimal') {
            Schema::table('parking_tickets', function (Blueprint $table): void {
                $table->decimal('total_hours', 10, 2)->default(0)->change();
            });
        }
    }
};
