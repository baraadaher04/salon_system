<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_service', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->unique(['appointment_id', 'service_id']);
        });

        if (Schema::hasColumn('appointments', 'service_id')) {
            $rows = DB::table('appointments')->whereNotNull('service_id')->get(['id', 'service_id']);
            foreach ($rows as $row) {
                DB::table('appointment_service')->insert([
                    'appointment_id' => $row->id,
                    'service_id' => $row->service_id,
                ]);
            }

            Schema::table('appointments', function (Blueprint $table) {
                $table->dropForeign(['service_id']);
            });
            Schema::table('appointments', function (Blueprint $table) {
                $table->dropColumn('service_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->foreignId('service_id')->nullable()->after('employee_id')->constrained()->cascadeOnDelete();
        });

        $pairs = DB::table('appointment_service')
            ->orderBy('appointment_id')
            ->orderBy('id')
            ->get()
            ->groupBy('appointment_id');

        foreach ($pairs as $appointmentId => $rows) {
            DB::table('appointments')->where('id', $appointmentId)->update([
                'service_id' => $rows->first()->service_id,
            ]);
        }

        Schema::dropIfExists('appointment_service');
    }
};
