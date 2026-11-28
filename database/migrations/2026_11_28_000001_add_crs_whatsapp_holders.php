<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            // link do grupo do WhatsApp, liberado só para quem comprou
            $table->string('whatsapp_group_url', 255)->nullable()->after('links');
            // CRS (só eventos +18): off | optional | required
            $table->string('crs_mode', 10)->default('off')->after('min_age');
        });

        Schema::table('orders', function (Blueprint $table) {
            // titular do 1º ingresso (no Privê pode ser diferente do comprador)
            $table->string('holder_name', 160)->nullable()->after('ticket_type_id');
            $table->string('crs', 20)->nullable()->after('partner_cpf');
            // e-mail opcional para receber o ingresso
            $table->string('ticket_email', 190)->nullable()->after('crs');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['holder_name', 'crs', 'ticket_email']));
        Schema::table('events', fn (Blueprint $t) => $t->dropColumn(['whatsapp_group_url', 'crs_mode']));
    }
};
