<?php

use Flarum\Database\Migration;
use Illuminate\Database\Schema\Blueprint;

return Migration::createTable('callboard_skills', function (Blueprint $table) {
    $table->increments('id');
    $table->string('name', 40);
    $table->string('slug', 40)->unique();
    $table->unsignedInteger('use_count')->default(0);

    $table->index('use_count');
});
