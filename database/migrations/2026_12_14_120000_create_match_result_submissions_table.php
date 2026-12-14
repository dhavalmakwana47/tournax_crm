<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_result_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->cascadeOnDelete();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('submitted_by')->constrained('users')->cascadeOnDelete();
            $table->string('type', 20)->default('proof');
            $table->string('status', 20)->default('pending');
            $table->unsignedSmallInteger('claimed_rank')->nullable();
            $table->unsignedSmallInteger('claimed_kills')->nullable();
            $table->text('reason')->nullable();
            $table->json('image_paths');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('organizer_note')->nullable();
            $table->timestamps();

            $table->index(['match_id', 'status'], 'mrs_match_status_idx');
            $table->index(['match_id', 'team_id'], 'mrs_match_team_idx');
            $table->index(['team_id', 'submitted_by'], 'mrs_team_user_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_result_submissions');
    }
};

