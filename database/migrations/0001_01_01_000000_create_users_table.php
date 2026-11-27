<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cidades e regiões vêm antes dos usuários (users.city_id)
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->char('state', 2);
            $table->boolean('active')->default(false);
            $table->timestamps();
        });

        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->constrained();
            $table->string('name', 120);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            // admin | producer | staff | participant
            $table->string('role', 20)->default('participant');
            $table->string('name', 160);
            $table->string('email', 190)->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->char('cpf', 11)->nullable()->unique();
            $table->date('birth_date')->nullable();
            $table->string('phone', 20)->nullable();
            $table->foreignId('city_id')->nullable()->constrained();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            // equipe de portaria pertence a um produtor
            $table->foreignId('producer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('producer_request')->default(false);
            $table->string('pix_key', 160)->nullable();
            $table->string('asaas_wallet_id', 80)->nullable();
            $table->string('asaas_customer_id', 80)->nullable();
            // área +18
            $table->boolean('adult_access')->default(false);
            $table->string('adult_pin_hash')->nullable();
            $table->timestamp('adult_since')->nullable();
            // active | blocked | deleted
            $table->string('status', 20)->default('active');
            $table->timestamp('terms_accepted_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
        Schema::dropIfExists('regions');
        Schema::dropIfExists('cities');
    }
};
