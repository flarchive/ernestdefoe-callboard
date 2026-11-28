<?php

use Flarum\Database\Migration;
use Illuminate\Database\Schema\Blueprint;

return Migration::createTable('callboard_post_skill', function (Blueprint $table) {
    $table->unsignedInteger('post_id');
    $table->unsignedInteger('skill_id');

    $table->primary(['post_id', 'skill_id']);
    $table->index('skill_id');
    $table->foreign('post_id')->references('id')->on('callboard_posts')->cascadeOnDelete();
    $table->foreign('skill_id')->references('id')->on('callboard_skills')->cascadeOnDelete();
});
