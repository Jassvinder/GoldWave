<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * T-255 (DOMAIN_LOGIC.md §2.2 "Member email and mobile", DATABASE_SCHEMA.md "T-255 additions") — a member's email is
 * optional and members may share an email or mobile. Staff (Super Admin, company Admin, Store Admin) log in by email, so
 * a staff email stays unique: a partial unique index on staff rows only. No existing row changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->dropUnique(['mobile']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->index('email');
            $table->index('mobile');
        });

        DB::statement("CREATE UNIQUE INDEX users_staff_email_unique ON users (email) WHERE role IN ('super_admin', 'admin', 'store_admin')");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX users_staff_email_unique');

        // Fails once two users share an email/mobile or an email is empty, which is the intended guard.
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['email']);
            $table->dropIndex(['mobile']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
            $table->unique('email');
            $table->unique('mobile');
        });
    }
};
