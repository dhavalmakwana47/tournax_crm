<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scrim_series', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('mode', 20)->default('squad');
            $table->string('status', 20)->default('draft');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->json('days_of_week');
            $table->unsignedTinyInteger('matches_per_session')->default(3);
            $table->unsignedSmallInteger('max_teams_per_slot')->default(16);
            $table->unsignedTinyInteger('max_players_per_team')->default(4);
            $table->foreignId('points_system_id')->nullable()->constrained('point_systems')->nullOnDelete();
            $table->boolean('auto_confirm_bookings')->default(false);
            $table->unsignedSmallInteger('booking_opens_hours_before')->default(24);
            $table->unsignedSmallInteger('booking_closes_minutes_before')->default(30);
            $table->timestamps();

            $table->index(['created_by', 'status']);
        });

        Schema::create('scrim_slot_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('scrim_series_id')->constrained('scrim_series')->cascadeOnDelete();
            $table->string('label')->nullable();
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['scrim_series_id', 'is_active']);
        });

        Schema::create('scrim_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('scrim_series_id')->constrained('scrim_series')->cascadeOnDelete();
            $table->foreignId('slot_template_id')->constrained('scrim_slot_templates')->cascadeOnDelete();
            $table->date('session_date');
            $table->string('status', 20)->default('open');
            $table->dateTime('booking_opens_at')->nullable();
            $table->dateTime('booking_closes_at')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->timestamps();

            $table->unique(['slot_template_id', 'session_date']);
            $table->index(['scrim_series_id', 'session_date', 'status']);
        });

        Schema::create('scrim_bookings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('scrim_session_id')->constrained('scrim_sessions')->cascadeOnDelete();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('booked_by')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['scrim_session_id', 'team_id']);
            $table->index(['scrim_session_id', 'status']);
        });

        Schema::create('scrim_session_standings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('scrim_session_id')->constrained('scrim_sessions')->cascadeOnDelete();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->unsignedSmallInteger('rank')->default(0);
            $table->unsignedInteger('matches')->default(0);
            $table->unsignedInteger('wins')->default(0);
            $table->unsignedInteger('kills')->default(0);
            $table->integer('placement_points')->default(0);
            $table->integer('kill_points')->default(0);
            $table->integer('points')->default(0);
            $table->timestamps();

            $table->unique(['scrim_session_id', 'team_id']);
            $table->index(['scrim_session_id', 'rank']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scrim_session_standings');
        Schema::dropIfExists('scrim_bookings');
        Schema::dropIfExists('scrim_sessions');
        Schema::dropIfExists('scrim_slot_templates');
        Schema::dropIfExists('scrim_series');
    }
};
