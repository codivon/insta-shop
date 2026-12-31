<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * v0.86.0 — «استعلام شاهکار» — the national-code LOCK of the seller
 * verification. When the paid matching inquiry (شاهراه) confirms that the
 * seller's mobile number belongs to the same person as the entered
 * national code, the code is stamped verified and becomes UNCHANGEABLE —
 * enforced in the BACKEND (the disabled attribute alone is removable via
 * devtools, the owner explicitly asked for the backend restriction:
 * «از طریق بک اند این محدودیت رو بزار، چون با اینسپکت گرفتن و حذف disable
 * فیلد میتوان تغییر داد»).
 *
 * Changing a locked code happens only after a support ticket: the admin
 * clears the stamp from the seller page («رفع قفل کد ملی») and the next
 * save re-runs the paid inquiry and re-locks on match.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seller_verifications', function (Blueprint $table) {
            $table->timestamp('national_code_verified_at')->nullable()->after('national_code');
            $table->string('national_code_verified_mobile', 15)->nullable()->after('national_code_verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('seller_verifications', function (Blueprint $table) {
            $table->dropColumn(['national_code_verified_at', 'national_code_verified_mobile']);
        });
    }
};
