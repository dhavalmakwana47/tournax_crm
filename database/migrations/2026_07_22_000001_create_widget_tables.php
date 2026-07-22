<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Widget Types (slot_list, leaderboard, round_list, certificate, obs_overlay, etc.)
        Schema::create('widget_types', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('default_layout_schema')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Widget Categories (free, bgmi, pubg, premium, seasonal, custom)
        Schema::create('widget_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // 3. Widget Templates
        Schema::create('widget_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('widget_type_id')->constrained('widget_types')->onDelete('cascade');
            $table->foreignId('widget_category_id')->nullable()->constrained('widget_categories')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('version')->default('1.0.0');
            $table->boolean('is_premium')->default(false);
            $table->string('min_app_version')->default('1.0.0');
            $table->enum('status', ['draft', 'published', 'archived'])->default('published');
            $table->boolean('is_default')->default(false);
            $table->json('colors_config')->nullable();
            $table->json('layout_config')->nullable();
            $table->json('typography_config')->nullable();
            $table->json('animations_config')->nullable();
            $table->string('checksum_sha256')->nullable();
            $table->timestamps();
        });

        // 4. Widget Assets
        Schema::create('widget_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('widget_template_id')->constrained('widget_templates')->onDelete('cascade');
            $table->string('asset_key'); // background, overlay, frame, badge_holder, etc.
            $table->string('file_name');
            $table->string('file_path');
            $table->string('mime_type')->default('image/png');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('hash_sha256')->nullable();
            $table->string('storage_disk')->default('public');
            $table->timestamps();
        });

        // 5. Widget Versioning Audit
        Schema::create('widget_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('widget_template_id')->constrained('widget_templates')->onDelete('cascade');
            $table->string('version');
            $table->json('snapshot_json');
            $table->string('changelog')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        // 6. Plan Access Rules for Premium Templates
        Schema::create('widget_plan_access', function (Blueprint $table) {
            $table->id();
            $table->foreignId('widget_template_id')->constrained('widget_templates')->onDelete('cascade');
            $table->foreignId('subscription_plan_id')->constrained('subscription_plans')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('widget_plan_access');
        Schema::dropIfExists('widget_versions');
        Schema::dropIfExists('widget_assets');
        Schema::dropIfExists('widget_templates');
        Schema::dropIfExists('widget_categories');
        Schema::dropIfExists('widget_types');
    }
};
