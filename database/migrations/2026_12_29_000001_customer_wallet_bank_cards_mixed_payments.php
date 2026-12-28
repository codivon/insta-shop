<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * v0.70.0 — کیف پول مشتری + کارت بانکی مشتری + پرداخت ترکیبی (W1–W6):
 *
 *  • customer_wallets / customer_wallet_transactions — کیف پول سمت مشتری
 *    (واریز از درگاه، برداشت به کارت، پرداخت سفارش، بازگشت وجه لغو/خطا) —
 *    جدول‌های کیف پولِ فروشنده (wallets / wallet_transactions) دست‌نخورده
 *    می‌مانند تا هیچ مسیر تسویهٔ موجودی مهاجرت نخواهد؛ دفتر مشتری جدول
 *    خودش را دارد (چهار نوع تراکنش: deposit / withdraw / purchase / refund).
 *
 *  • customer_bank_cards — فقط «یک کارت» برای هر مشتری (درخواست مالک:
 *    مقصد برداشت؛ unique روی customer_id محدودیت را در سطح دیتابیس
 *    تضمین می‌کند).
 *
 *  • customer_wallet_deposits — ردیف درانتظارِ «واریز به کیف پول از درگاه»
 *    (آینهٔ wallet_deposits فروشنده؛ callback هماَنگ HMAC).
 *
 *  • orders.wallet_paid_amount — بخشی از کل سفارش که هنگام ثبت سفارش از
 *    کیف پول مشتری بدهکار شده است (پرداخت ترکیبی: باقی‌مانده آنلاین از
 *    درگاه). تسهیم فقط روی همین باقی‌مانده می‌نشیند؛ سهم کیف‌پولیِ هر
 *    فروشگاه مستقیماً به کیف پول فروشنده وارد می‌شود (به‌همراه snapshot
 *    کامل در orders.commissions برای گزارش‌ها).
 */
return new class extends Migration
{
    private function columnIfMissing(string $table, string $name, Closure $add): void
    {
        if (! Schema::hasColumn($table, $name)) {
            Schema::table($table, $add);
        }
    }

    public function up(): void
    {
        if (! Schema::hasTable('customer_wallets')) {
            Schema::create('customer_wallets', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('customer_id')->unique()->constrained()->cascadeOnDelete();
                $table->unsignedBigInteger('balance')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('customer_wallet_transactions')) {
            Schema::create('customer_wallet_transactions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('customer_wallet_id')->constrained()->cascadeOnDelete();
                $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
                $table->string('type', 20); // deposit | withdraw | purchase | refund
                $table->unsignedBigInteger('amount');
                $table->string('status', 20)->default('done'); // done | pending | rejected
                $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
                $table->string('description')->nullable();
                $table->string('card_number', 32)->nullable();
                $table->string('sheba', 32)->nullable();
                $table->string('admin_note', 300)->nullable();
                $table->json('meta')->nullable();
                $table->timestamps();

                $table->index(['customer_wallet_id', 'created_at']);
                $table->index('order_id');
            });
        }

        if (! Schema::hasTable('customer_bank_cards')) {
            Schema::create('customer_bank_cards', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('customer_id')->unique()->constrained()->cascadeOnDelete();
                $table->string('holder_name', 120);
                $table->string('card_number', 32);
                $table->string('sheba', 32)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('customer_wallet_deposits')) {
            Schema::create('customer_wallet_deposits', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
                $table->unsignedBigInteger('amount');
                $table->string('gateway', 40)->nullable();
                $table->string('gateway_ref', 120)->nullable();
                $table->string('status', 20)->default('pending'); // pending | done | failed | canceled
                $table->string('message', 200)->nullable();
                $table->json('meta')->nullable();
                $table->timestamps();

                $table->index(['customer_id', 'status']);
            });
        }

        $this->columnIfMissing('orders', 'wallet_paid_amount', function (Blueprint $table): void {
            $table->unsignedBigInteger('wallet_paid_amount')->default(0)->after('split_payment');
        });
    }

    public function down(): void
    {
        $this->columnIfMissing('orders', 'wallet_paid_amount', function (Blueprint $table): void {
            $table->dropColumn('wallet_paid_amount');
        });

        foreach (['customer_wallet_deposits', 'customer_bank_cards', 'customer_wallet_transactions', 'customer_wallets'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
