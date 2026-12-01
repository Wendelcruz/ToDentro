<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cities', function (Blueprint $table) {
            $table->unsignedInteger('ibge_code')->nullable()->unique()->after('id');
            $table->string('slug', 140)->nullable()->after('name');
            // fuso do município (Acre e oeste do AM -5, Manaus/MT/MS/RO/RR -4, Noronha -2)
            $table->string('timezone', 40)->default('America/Sao_Paulo')->after('state');
            $table->index(['state', 'slug']);
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::table('cities', function (Blueprint $table) {
            $table->dropIndex(['state', 'slug']);
            $table->dropIndex(['name']);
            $table->dropUnique(['ibge_code']);
            $table->dropColumn(['ibge_code', 'slug', 'timezone']);
        });
    }
};
