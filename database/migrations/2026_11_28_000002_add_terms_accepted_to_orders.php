<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // quando o comprador aceitou o termo de ciência (uso do valor e prazo de desistência)
            $table->timestamp('terms_accepted_at')->nullable()->after('ticket_email');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('terms_accepted_at'));
    }
};
