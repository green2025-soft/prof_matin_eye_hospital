<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('central')->table('subscriptions', function (Blueprint $table): void {
            $table->unsignedTinyInteger('invoice_generation_days_before')
                ->nullable()
                ->after('billing_interval')
                ->index();
        });

        Schema::connection('central')->table('invoices', function (Blueprint $table): void {
            $table->string('public_token', 64)->nullable()->unique('invoices_public_token_unique')->after('issued_at');
        });

        Schema::connection('central')->table('checkout_attempts', function (Blueprint $table): void {
            $table->string('manual_method_name', 80)->nullable()->after('provider');
            $table->text('proof_path')->nullable()->after('notes');
        });

        $invoices = DB::connection('central')->table('invoices')
            ->whereNotNull('issued_at')
            ->whereIn('status', ['issued', 'partially_paid', 'paid'])
            ->whereNull('public_token')
            ->orderBy('id');

        $invoices->chunkById(100, function ($records): void {
            foreach ($records as $record) {
                DB::connection('central')->table('invoices')
                    ->where('id', $record->id)
                    ->update(['public_token' => bin2hex(random_bytes(32))]);
            }
        });
    }

    public function down(): void
    {
        Schema::connection('central')->table('checkout_attempts', function (Blueprint $table): void {
            $table->dropColumn(['manual_method_name', 'proof_path']);
        });

        Schema::connection('central')->table('invoices', function (Blueprint $table): void {
            $table->dropUnique('invoices_public_token_unique');
            $table->dropColumn('public_token');
        });

        Schema::connection('central')->table('subscriptions', function (Blueprint $table): void {
            $table->dropIndex('subscriptions_invoice_generation_days_before_index');
            $table->dropColumn('invoice_generation_days_before');
        });
    }
};
