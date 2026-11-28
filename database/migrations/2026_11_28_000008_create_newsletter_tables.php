<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // People who asked for the newsletter (confirmed by email, or from
        // their account). Unsubscribed ones are kept only as long as needed.
        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('locale', 5);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('token', 40)->unique();      // confirm / unsubscribe links
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();
        });

        // A newsletter, written per language (empty languages fall back).
        Schema::create('newsletters', function (Blueprint $table) {
            $table->id();
            $table->json('subject');                     // {nl, en, ar}
            $table->json('body');                        // {nl, en, ar}, plain text
            $table->json('product_ids')->nullable();     // featured products
            $table->string('status', 10)->default('draft');   // draft | sending | sent
            $table->unsignedInteger('recipients')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        // Who already got which newsletter (sending goes in batches).
        Schema::create('newsletter_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('newsletter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('newsletter_subscriber_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->unique(['newsletter_id', 'newsletter_subscriber_id'], 'newsletter_delivery_unique');
        });

        // Customers who already ticked "newsletter" in their profile agreed
        // to it: they become (confirmed) subscribers.
        $now = now();
        \Illuminate\Support\Facades\DB::table('users')->where('newsletter_opt_in', true)->orderBy('id')
            ->each(function ($user) use ($now) {
                \Illuminate\Support\Facades\DB::table('newsletter_subscribers')->insertOrIgnore([
                    'email' => strtolower(trim($user->email)),
                    'locale' => $user->locale ?? config('app.locale', 'nl'),
                    'user_id' => $user->id,
                    'token' => \Illuminate\Support\Str::random(40),
                    'confirmed_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_deliveries');
        Schema::dropIfExists('newsletters');
        Schema::dropIfExists('newsletter_subscribers');
    }
};
