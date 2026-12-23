<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            // 'manual' = transfer + upload bukti (alur lama), 'midtrans' = payment gateway.
            // Data lama otomatis berstatus 'manual'.
            $table->string('payment_method')->default('manual')->after('payment_proof_url');

            // Hanya diisi untuk 'midtrans' (null untuk 'manual'). Lihat App\Enums\PaymentStatus.
            $table->string('payment_status')->nullable()->after('payment_method');

            $table->unsignedInteger('amount')->nullable()->after('payment_status');
            $table->string('order_id')->nullable()->unique()->after('amount');
            $table->string('snap_token')->nullable()->after('order_id');
            $table->string('payment_type')->nullable()->after('snap_token');
            $table->string('transaction_id')->nullable()->after('payment_type');
            $table->timestamp('payment_expires_at')->nullable()->after('transaction_id');
            $table->timestamp('paid_at')->nullable()->after('payment_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropUnique(['order_id']);
            $table->dropColumn([
                'payment_method',
                'payment_status',
                'amount',
                'order_id',
                'snap_token',
                'payment_type',
                'transaction_id',
                'payment_expires_at',
                'paid_at',
            ]);
        });
    }
};
