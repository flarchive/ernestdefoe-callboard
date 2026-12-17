<?php

use Flarum\Database\Migration;
use Flarum\Group\Group;

return Migration::addPermissions([
    'ernestdefoe-callboard.view' => Group::GUEST_ID,
    'ernestdefoe-callboard.post' => Group::MEMBER_ID,
    'ernestdefoe-callboard.request' => Group::MEMBER_ID,
    'ernestdefoe-callboard.moderate' => Group::MODERATOR_ID,
]);
