<?php

use Flarum\Database\Migration;
use Illuminate\Database\Schema\Blueprint;

// The words of each post's title, summary and skills, lower case: search matches a typed
// word against the start of these (an index lookup), never a LIKE with a leading wildcard.
return Migration::createTable('callboard_post_words', function (Blueprint $table) {
    $table->unsignedInteger('post_id');
    $table->string('word', 30);

    $table->primary(['post_id', 'word']);
    $table->index('word');
    $table->foreign('post_id')->references('id')->on('callboard_posts')->cascadeOnDelete();
});
