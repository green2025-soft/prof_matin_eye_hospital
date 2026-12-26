<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('tenant')->table('prescription_medicines', function (Blueprint $table): void {
            $table->string('administration_route', 20)->nullable();
            $table->string('directions_bn')->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('tenant')->table('prescription_medicines', function (Blueprint $table): void {
            $table->dropColumn(['administration_route', 'directions_bn']);
        });
    }
};
