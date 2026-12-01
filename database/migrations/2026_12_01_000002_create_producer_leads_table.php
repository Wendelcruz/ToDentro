<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // produtores interessados (página /para-produtores); base própria, com autorização de contato
        Schema::create('producer_leads', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('email', 190)->index();
            $table->string('phone', 20);
            $table->string('instagram', 60)->nullable();
            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_type', 30);
            $table->string('frequency', 30);
            $table->text('message')->nullable();
            $table->timestamp('consent_at');
            $table->string('status', 20)->default('new')->index(); // new, contacted, converted, discarded
            $table->text('notes')->nullable();
            $table->string('utm_source', 80)->nullable();
            $table->string('utm_medium', 80)->nullable();
            $table->string('utm_campaign', 120)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('producer_leads');
    }
};
