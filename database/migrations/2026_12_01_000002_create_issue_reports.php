<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Report a problem": a screenshot of the page plus a description, sent from
 * the shop or the admin panel. Who sees the button is a shop setting (a group)
 * plus a per-user switch.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Small key/value store for settings the owner changes in the admin panel.
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('issue_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // Guests may leave an address so the shop can answer.
            $table->string('email')->nullable();
            $table->text('description');
            // Private (local disk), served to the owner only.
            $table->string('screenshot_path')->nullable();
            $table->string('page_url', 2000);
            $table->string('viewport', 20)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('locale', 5)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::table('users', function (Blueprint $table) {
            // Shows the button to this person whatever the group setting is.
            $table->boolean('can_report_issues')->default(false)->after('permissions');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('can_report_issues');
        });
        Schema::dropIfExists('issue_reports');
        Schema::dropIfExists('settings');
    }
};
