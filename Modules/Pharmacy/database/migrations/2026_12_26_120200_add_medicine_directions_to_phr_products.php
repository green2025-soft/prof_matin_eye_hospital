<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('tenant')->table('phr_products', function (Blueprint $table): void {
            $table->string('duration', 100)->nullable();
            $table->string('dosage_en', 100)->nullable();
            $table->string('dosage_bn')->nullable();
            $table->string('instruction_en')->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('tenant')->table('phr_products', function (Blueprint $table): void {
            $table->dropColumn(['duration', 'dosage_en', 'dosage_bn', 'instruction_en']);
        });
    }
};
