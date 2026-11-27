<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invites', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('created_by')->constrained('users');
            $table->integer('max_uses')->default(1);
            $table->integer('uses')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->string('note', 160)->nullable();
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producer_id')->constrained('users');
            $table->string('title', 160);
            $table->string('slug', 180);
            $table->text('description')->nullable();
            $table->foreignId('city_id')->constrained();
            $table->foreignId('region_id')->nullable()->constrained()->nullOnDelete();
            $table->string('neighborhood', 120)->nullable();
            $table->string('address');
            $table->boolean('address_hidden')->default(true);
            $table->text('links')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('cover', 190)->nullable();
            // buyer | producer
            $table->string('fee_payer', 10)->default('buyer');
            $table->boolean('adult')->default(false);
            $table->unsignedTinyInteger('min_age')->default(0);
            // draft | published | cancelled
            $table->string('status', 20)->default('draft');
            $table->timestamps();

            $table->index(['adult', 'city_id', 'status', 'starts_at']);
        });

        Schema::create('event_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('path', 190);
            $table->timestamps();
        });

        Schema::create('ticket_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained();
            // geral | casal | solteiro | solteira
            $table->string('kind', 10);
            $table->string('name', 80);
            $table->unsignedInteger('price_cents');
            $table->unsignedInteger('quantity');
            $table->string('color', 9)->nullable();
            $table->boolean('active')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('event_id')->constrained();
            $table->foreignId('ticket_type_id')->constrained();
            // pending | paid | refunded | cancelled
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('price_cents');
            $table->unsignedInteger('fee_cents');
            $table->unsignedInteger('total_cents');
            $table->unsignedInteger('producer_cents');
            $table->string('partner_name', 160)->nullable();
            $table->char('partner_cpf', 11)->nullable();
            $table->string('gateway', 20);
            $table->string('gateway_ref', 80)->nullable()->index();
            $table->string('pay_url')->nullable();
            $table->boolean('split')->default(false);
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();

            $table->index(['event_id', 'status']);
            $table->index(['ticket_type_id', 'status']);
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained();
            $table->foreignId('event_id')->constrained();
            $table->string('kind', 10);
            $table->string('label', 80)->default('');
            $table->string('color', 9)->default('#999999');
            $table->string('holder_name', 160);
            $table->char('holder_cpf', 11)->nullable();
            $table->string('code', 40)->unique();
            // valid | cancelled
            $table->string('status', 20)->default('valid');
            $table->timestamp('checked_in_at')->nullable();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained();
            $table->foreignId('producer_id')->constrained('users');
            $table->unsignedInteger('amount_cents');
            $table->string('pix_key', 160);
            // requested | paid | rejected
            $table->string('status', 20)->default('requested');
            $table->string('note')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('support_threads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('event_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject', 160);
            // open | answered | closed
            $table->string('status', 20)->default('open');
            $table->timestamps();
        });

        Schema::create('support_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thread_id')->constrained('support_threads')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 20);
            $table->string('event', 60)->nullable();
            $table->longText('payload');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['webhook_logs', 'support_messages', 'support_threads', 'announcements', 'payouts', 'tickets', 'orders', 'ticket_types', 'event_photos', 'events', 'invites'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
