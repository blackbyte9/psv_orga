<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('members')
            || ! Schema::hasColumns('members', ['first_name', 'last_name', 'member_number', 'membership_type_id'])
            || Schema::hasColumn('membership_types', 'category')
            || Schema::hasTable('contacts')
            || Schema::hasTable('contact_guardian')
            || Schema::hasTable('membership_contracts')) {
            throw new RuntimeException(
                'Member restructuring stopped: unexpected or partially migrated schema. '
                .'No schema changes were made by this migration. See README: Sichere Mitglieder-Umstrukturierung.'
            );
        }

        if (DB::table('members')->exists()) {
            throw new RuntimeException(
                'Member restructuring stopped: legacy members exist (including soft-deleted records). '
                .'No schema changes were made by this migration. Back up the database and explicitly resolve '
                .'contact, contract holder, family and membership type mappings before importing. '
                .'See README: Sichere Mitglieder-Umstrukturierung.'
            );
        }

        Schema::drop('members');

        Schema::table('membership_types', function (Blueprint $table) {
            $table->string('category')->default('active_adult')->after('name');
        });

        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('gender', 10)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('phone_2')->nullable();
            $table->string('street')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('city')->nullable();
            $table->unsignedSmallInteger('weight_kg')->nullable();
            $table->unsignedSmallInteger('height_cm')->nullable();
            $table->string('riding_experience')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['last_name', 'first_name']);
        });

        Schema::create('contact_guardian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guardian_id')->constrained('contacts')->cascadeOnDelete();
            $table->string('relationship')->nullable();
            $table->boolean('is_legal_guardian')->default(true);
            $table->timestamps();
            $table->unique(['contact_id', 'guardian_id']);
        });

        Schema::create('membership_contracts', function (Blueprint $table) {
            $table->id();
            $table->string('contract_number')->unique();
            $table->foreignId('holder_id')->constrained('contacts')->restrictOnDelete();
            $table->boolean('is_family')->default(false);
            $table->date('starts_at');
            $table->date('ends_at')->nullable();
            $table->string('account_holder')->nullable();
            $table->string('iban', 34)->nullable();
            $table->string('bic', 11)->nullable();
            $table->string('mandate_reference')->nullable();
            $table->date('mandate_signed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('membership_contract_id')->constrained()->restrictOnDelete();
            $table->foreignId('contact_id')->constrained()->restrictOnDelete();
            $table->foreignId('membership_type_id')->constrained()->restrictOnDelete();
            $table->string('member_number')->unique();
            $table->date('joined_at');
            $table->date('left_at')->nullable();
            $table->string('wlsb_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['membership_contract_id', 'contact_id']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Member restructuring cannot be safely reversed. Restore a verified pre-upgrade backup '
            .'with its matching application version. See README: Sichere Mitglieder-Umstrukturierung.'
        );
    }
};
