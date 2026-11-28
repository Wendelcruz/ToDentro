<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // dados da transação confirmada no gateway (InfinitePay: transaction_nsu, slug da fatura)
            $table->string('gateway_txn', 80)->nullable()->after('gateway_ref');
            $table->string('gateway_slug', 80)->nullable()->after('gateway_txn');
            $table->string('capture_method', 20)->nullable()->after('gateway_slug');
            $table->string('receipt_url', 255)->nullable()->after('capture_method');
            // gateways sem estorno por API: o admin faz no app e marca como feito
            $table->timestamp('manual_refund_at')->nullable()->after('refunded_at');
            $table->timestamp('manual_refund_done_at')->nullable()->after('manual_refund_at');
            $table->index('manual_refund_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['manual_refund_at']);
            $table->dropColumn(['gateway_txn', 'gateway_slug', 'capture_method', 'receipt_url', 'manual_refund_at', 'manual_refund_done_at']);
        });
    }
};
