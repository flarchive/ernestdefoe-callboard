<?php

use Flarum\Database\Migration;
use Illuminate\Database\Schema\Blueprint;

return Migration::createTable('callboard_interests', function (Blueprint $table) {
    $table->increments('id');
    $table->unsignedInteger('post_id');
    $table->unsignedInteger('user_id');
    $table->string('skill', 40)->nullable();
    $table->text('message')->nullable();
    $table->string('status', 10)->default('pending');
    $table->dateTime('created_at');
    $table->dateTime('answered_at')->nullable();

    // One request per member per post.
    $table->unique(['post_id', 'user_id']);
    $table->index('user_id');
    $table->foreign('post_id')->references('id')->on('callboard_posts')->cascadeOnDelete();
    $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
});
