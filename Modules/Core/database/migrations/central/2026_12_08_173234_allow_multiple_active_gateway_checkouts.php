<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('central')->table('checkout_attempts', function (Blueprint $table): void {
            $table->index('active_invoice_id', 'checkout_attempts_active_invoice_id_index');
            $table->dropUnique('checkout_attempts_active_invoice_id_unique');
        });
    }

    public function down(): void
    {
        Schema::connection('central')->table('checkout_attempts', function (Blueprint $table): void {
            $table->unique('active_invoice_id', 'checkout_attempts_active_invoice_id_unique');
            $table->dropIndex('checkout_attempts_active_invoice_id_index');
        });
    }
};
