<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('central')->table('checkout_attempts', function (Blueprint $table): void {
            $table->string('manual_method_id', 64)->nullable()->after('manual_method_name');
        });
    }

    public function down(): void
    {
        Schema::connection('central')->table('checkout_attempts', function (Blueprint $table): void {
            $table->dropColumn('manual_method_id');
        });
    }
};
