<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('halakhata_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->date('event_date');
            $table->text('description')->nullable();
            $table->decimal('target_amount', 12, 2)->default(0);
            $table->string('status')->default('upcoming'); // upcoming, active, completed, cancelled
            $table->timestamps();
        });

        Schema::create('halakhata_event_customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('halakhata_event_id')->constrained('halakhata_events')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->decimal('initial_due', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->string('invitation_status')->default('pending'); // pending, invited, attended, settled
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['halakhata_event_id', 'customer_id'], 'halakhata_event_cust_unique');
        });

        Schema::create('halakhata_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default('sms'); // sms, email
            $table->string('title');
            $table->string('subject')->nullable();
            $table->text('body');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('halakhata_comm_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('halakhata_event_id')->nullable()->constrained('halakhata_events')->nullOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('halakhata_templates')->nullOnDelete();
            $table->string('channel'); // sms, email, call
            $table->string('recipient')->nullable();
            $table->string('subject')->nullable();
            $table->text('message')->nullable();
            $table->string('status')->default('sent'); // queued, sent, delivered, failed, completed
            $table->json('meta')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('halakhata_comm_logs');
        Schema::dropIfExists('halakhata_templates');
        Schema::dropIfExists('halakhata_event_customers');
        Schema::dropIfExists('halakhata_events');
    }
};
