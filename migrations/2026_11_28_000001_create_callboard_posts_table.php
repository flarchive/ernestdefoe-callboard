<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return [
    'up' => function (Builder $schema) {
        // The board's index is named from the connection's prefix: Laravel's generated name
        // (prefix + table + three columns) passes MySQL's 64 characters with longer prefixes.
        $prefix = $schema->getConnection()->getTablePrefix();

        $schema->create('callboard_posts', function (Blueprint $table) use ($prefix) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->string('title', 120);
            $table->string('slug', 120);
            $table->string('summary', 280);
            $table->mediumText('details')->nullable();
            $table->string('type', 16);
            $table->string('compensation', 10)->nullable();
            $table->string('status', 12)->default('open');
            $table->string('color', 9)->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('expiry_notified_at')->nullable();
            $table->unsignedInteger('discussion_id')->nullable();
            // Garage is optional: no foreign key, the link is checked when it is set and when it is read.
            $table->unsignedInteger('garage_build_id')->nullable();
            $table->unsignedInteger('interest_count')->default(0);
            $table->dateTime('hidden_at')->nullable();
            $table->dateTime('last_activity_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'expires_at', 'last_activity_at'], $prefix.'callboard_posts_board_index');
            $table->index(['user_id', 'status']);
            $table->index(['type', 'status']);
            $table->index('discussion_id');
            $table->index('garage_build_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('discussion_id')->references('id')->on('discussions')->nullOnDelete();
        });
    },
    'down' => function (Builder $schema) {
        $schema->dropIfExists('callboard_posts');
    },
];
