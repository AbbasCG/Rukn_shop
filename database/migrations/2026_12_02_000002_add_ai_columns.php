<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Columns for the AI features:
 * - products.seo: {nl|en|ar: {title, description, feed_title}} for search engines and shopping feeds;
 * - products.review_summary: {nl|en|ar: text, count: reviews it is based on};
 * - product_images.alt: {nl|en|ar: text} describing the photo;
 * - reviews.ai_flag / ai_reason: what moderation noticed (spam, abuse, personal data, off topic), reason {nl|en|ar};
 * - contact_messages.ai_category / ai_priority: what the message is about and how urgent;
 * - issue_reports.ai_summary / ai_cause {nl|en|ar} / ai_priority: a first reading of the report.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('seo')->nullable()->after('translations');
            $table->json('review_summary')->nullable()->after('seo');
        });
        Schema::table('product_images', function (Blueprint $table) {
            $table->json('alt')->nullable()->after('path');
        });
        Schema::table('reviews', function (Blueprint $table) {
            $table->string('ai_flag', 20)->nullable()->after('status');
            $table->json('ai_reason')->nullable()->after('ai_flag');
        });
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->string('ai_category', 20)->nullable()->after('locale');
            $table->string('ai_priority', 10)->nullable()->after('ai_category');
        });
        Schema::table('issue_reports', function (Blueprint $table) {
            $table->json('ai_summary')->nullable()->after('description');
            $table->json('ai_cause')->nullable()->after('ai_summary');
            $table->string('ai_priority', 10)->nullable()->after('ai_cause');
        });
    }

    public function down(): void
    {
        Schema::table('issue_reports', fn (Blueprint $t) => $t->dropColumn(['ai_summary', 'ai_cause', 'ai_priority']));
        Schema::table('contact_messages', fn (Blueprint $t) => $t->dropColumn(['ai_category', 'ai_priority']));
        Schema::table('reviews', fn (Blueprint $t) => $t->dropColumn(['ai_flag', 'ai_reason']));
        Schema::table('product_images', fn (Blueprint $t) => $t->dropColumn('alt'));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['seo', 'review_summary']));
    }
};
