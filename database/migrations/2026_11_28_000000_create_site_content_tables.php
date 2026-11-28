<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('banned_at')->nullable()->after('remember_token');
        });

        // Editable site copy (About, Now, socials, maintenance flag...) as key => JSON value.
        Schema::create('site_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('excerpt', 500)->nullable();
            $table->longText('body')->comment('markdown');
            $table->string('cover_url')->nullable();
            $table->timestamp('published_at')->nullable()->index()->comment('null = draft; future = scheduled');
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('post_tag', function (Blueprint $table) {
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['post_id', 'tag_id']);
        });

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('commentable');
            $table->text('body');
            $table->timestamp('approved_at')->nullable()->index()->comment('null = waiting for moderation');
            $table->timestamps();
        });

        Schema::create('guestbook_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('body', 500);
            $table->boolean('is_pinned')->default(false);
            $table->timestamp('approved_at')->nullable()->index()->comment('null = waiting for moderation');
            $table->timestamps();
        });

        Schema::create('favourites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('favouritable');
            $table->timestamps();
            $table->unique(['user_id', 'favouritable_type', 'favouritable_id']);
        });

        Schema::create('reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('reactable');
            $table->string('type', 20);
            $table->timestamps();
            $table->unique(['user_id', 'reactable_type', 'reactable_id', 'type']);
        });

        Schema::create('recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('category', 20)->comment('anime, game, music, other');
            $table->string('title');
            $table->string('url')->nullable();
            $table->text('note')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->text('reply')->nullable()->comment("the owner's reply");
            $table->timestamps();
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('subject');
            $table->text('body');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('read_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('uses_items', function (Blueprint $table) {
            $table->id();
            $table->string('category');
            $table->string('name');
            $table->string('description')->nullable();
            $table->string('url')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('workouts', function (Blueprint $table) {
            $table->id();
            $table->date('performed_on')->index();
            $table->string('title');
            $table->string('focus', 30)->comment('push, pull, legs, upper, lower, full, cardio, other');
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('workout_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_id')->constrained()->cascadeOnDelete();
            $table->string('exercise')->index();
            $table->unsignedSmallInteger('sets')->default(1);
            $table->unsignedSmallInteger('reps')->default(1);
            $table->decimal('weight_kg', 6, 2)->default(0);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        // Owner curation on synced content. Syncs upsert named columns only, so these survive every sync.
        foreach (['github_repos', 'steam_games', 'anime_entries'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->boolean('is_hidden')->default(false);
                $table->boolean('is_pinned')->default(false);
                $table->string('owner_note', 500)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['github_repos', 'steam_games', 'anime_entries'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn(['is_hidden', 'is_pinned', 'owner_note']);
            });
        }

        Schema::dropIfExists('workout_sets');
        Schema::dropIfExists('workouts');
        Schema::dropIfExists('uses_items');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('recommendations');
        Schema::dropIfExists('reactions');
        Schema::dropIfExists('favourites');
        Schema::dropIfExists('guestbook_entries');
        Schema::dropIfExists('comments');
        Schema::dropIfExists('post_tag');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('site_settings');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('banned_at');
        });
    }
};
