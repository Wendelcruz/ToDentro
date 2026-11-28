<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // produtor que recebe as vendas direto na própria InfinitePay (aprovado pelo admin)
            $table->string('infinitepay_handle', 60)->nullable()->after('pix_key');
            $table->boolean('direct_payments')->default(false)->after('infinitepay_handle');
        });

        // fatura da taxa do Tô Dentro para produtores que recebem direto
        Schema::create('fee_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producer_id')->constrained('users');
            $table->unsignedInteger('amount_cents');
            $table->unsignedInteger('orders_count');
            // open | paid | cancelled
            $table->string('status', 20)->default('open');
            $table->timestamp('due_at');
            $table->string('pay_url')->nullable();
            $table->string('gateway_txn', 80)->nullable();
            $table->string('gateway_slug', 80)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index(['producer_id', 'status']);
        });

        Schema::table('orders', function (Blueprint $table) {
            // quem recebeu o dinheiro: platform (conta do Tô Dentro) | producer (conta do produtor)
            $table->string('receiver', 10)->default('platform')->after('gateway');
            $table->foreignId('fee_invoice_id')->nullable()->after('receiver')->constrained('fee_invoices')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('fee_invoice_id');
            $table->dropColumn('receiver');
        });
        Schema::dropIfExists('fee_invoices');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['infinitepay_handle', 'direct_payments']));
    }
};
