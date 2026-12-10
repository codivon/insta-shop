<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * v0.34.0 — «بازار پکیج‌ها» tables (port of the shop-pro packages system).
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1) cached marketplace catalog (offline-tolerant listing)
        Schema::create('packages_cache', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('latest_version', 50);
            $table->string('author')->nullable();
            $table->string('category')->nullable();
            $table->string('thumbnail')->nullable();
            $table->unsignedBigInteger('price')->default(0);
            $table->boolean('is_free')->default(false);
            $table->json('meta')->nullable();
            $table->json('versions')->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();
        });

        // 2) installed modules
        Schema::create('installed_modules', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('version', 50);
            $table->string('license_key')->nullable();
            $table->timestamp('license_expires_at')->nullable();
            $table->timestamp('last_verified_at')->nullable();
            $table->timestamp('installed_at');
            $table->timestamp('updated_at_app')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('status', 20)->default('installed');
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index(['slug', 'version']);
            $table->index('license_expires_at');
        });

        // 3) purchase ledger
        Schema::create('package_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('package_slug');
            $table->string('package_name');
            $table->string('version', 50)->nullable();
            $table->unsignedBigInteger('amount')->default(0);
            $table->string('currency', 10)->default('IRT');
            $table->string('gateway')->nullable();
            $table->string('transaction_id')->nullable();
            $table->string('license_key')->nullable();
            $table->timestamp('license_expires_at')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('payment_url')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['admin_id', 'status']);
            $table->index('package_slug');
            $table->index('transaction_id');
        });

        // 4) install/update/uninstall history
        Schema::create('module_install_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('module_slug');
            $table->string('module_name')->nullable();
            $table->string('action', 20);
            $table->string('from_version', 50)->nullable();
            $table->string('to_version', 50)->nullable();
            $table->string('status', 20)->default('running');
            $table->text('message')->nullable();
            $table->json('details')->nullable();
            $table->timestamps();

            $table->index(['module_slug', 'action']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('module_install_logs');
        Schema::dropIfExists('package_purchases');
        Schema::dropIfExists('installed_modules');
        Schema::dropIfExists('packages_cache');
    }
};
