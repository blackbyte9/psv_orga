<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('membership_contracts', function (Blueprint $table): void {
            $table->string('payment_method')->nullable();
        });

        Schema::create('membership_mandates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('membership_contract_id')->constrained()->restrictOnDelete();
            $table->string('account_holder')->nullable();
            $table->string('iban', 34)->nullable();
            $table->string('bic', 11)->nullable();
            $table->string('mandate_reference')->nullable();
            $table->date('signed_at')->nullable();
            $table->string('evidence_reference')->nullable();
            $table->string('status')->default('draft');
            $table->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->date('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('membership_mandates') && DB::table('membership_mandates')->exists()) {
            throw new RuntimeException('Mandate evidence exists; this migration cannot be safely reversed.');
        }

        if (DB::table('membership_contracts')->whereNotNull('payment_method')->exists()) {
            throw new RuntimeException('Payment methods exist; this migration cannot be safely reversed.');
        }

        Schema::dropIfExists('membership_mandates');
        Schema::table('membership_contracts', function (Blueprint $table): void {
            $table->dropColumn('payment_method');
        });
    }
};
