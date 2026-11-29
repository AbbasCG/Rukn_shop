<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Anonymous visitor statistics, without cookies. No IP address or
        // browser string is stored: "visitor" is a hash with a salt that
        // changes every day and is then thrown away.
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->date('day');                       // shop time zone
            $table->char('visitor', 16);
            $table->string('type', 10)->default('pageview');   // pageview, cart, order
            $table->string('route', 60)->nullable();
            $table->string('path', 255)->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('locale', 5)->nullable();
            $table->string('source', 80)->nullable();   // Instagram, Google, direct, other site
            $table->string('utm_medium', 80)->nullable();
            $table->string('utm_campaign', 120)->nullable();
            $table->string('device', 10)->nullable();   // mobile, tablet, desktop
            $table->char('country', 2)->nullable();
            $table->timestamp('created_at');
            $table->index(['day', 'type']);
            $table->index(['day', 'visitor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
