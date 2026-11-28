# Callboard

A light, sticky-note board where members post collaboration calls for Flarum 2.

![The board](https://raw.githubusercontent.com/ernestdefoe/callboard/1.0.0/screenshots/board.png)

- **Post a call**: looking for collaborators, offering to collaborate, looking for a specialist, or a project opportunity. Mark it paid or volunteer, tag the skills and technologies, and give it an end date.
- **Browse the board**: filter by type, skill, paid or volunteer, and status, or search. The filters stay in the address, so a filtered board can be shared.
![A call, as its author sees it](https://raw.githubusercontent.com/ernestdefoe/callboard/1.0.0/screenshots/post.png)

- **"I'm interested"**: members send a request with the skill they bring and a short note. Only the author reads the note, and no email address is ever shown. The author accepts or declines, and with flarum/messages a "Message" button opens a private conversation.
- **Statuses and end dates**: Open, In discussion, Filled, Closed. A post comes off the board at its end date by itself. Authors are reminded three days before, and can renew.
- **Comments** live in a linked discussion, started when the author asks or with every post (admin's choice).
- **Profiles** get a Callboard tab with the member's posts.

![On a phone](https://raw.githubusercontent.com/ernestdefoe/callboard/1.0.0/screenshots/phone-board.png) ![Filters on a phone](https://raw.githubusercontent.com/ernestdefoe/callboard/1.0.0/screenshots/phone-filters.png)

Optional bridges:

- **Garage**: turn a post into a Garage team build and invite the members you accepted, through Garage's own team invites.
- **Corkboard**: put a post's discussion on a Corkboard board.
- **Dossier**: Dossier's skill catalogue is suggested while tagging skills.

## Install

```sh
composer require ernestdefoe/callboard
php flarum migrate
php flarum cache:clear
```

Callboard's reminder runs on Flarum's scheduler: make sure `php flarum schedule:run` runs every minute from cron.

## Settings

Which post types members may use, how long a post runs (default and maximum), how many open posts a member may have, whether everyone sees who is interested (the notes stay private either way), when the linked discussion is started and in which tag, and the skills list (rename, merge, delete).

Posts and requests per day are limits too (moderators aren't limited).

Permissions: view the board, post, send requests, moderate.

## Support

Questions and bug reports: [ernestdefoe.online](https://ernestdefoe.online).

[![Buy me a coffee](https://img.shields.io/badge/Buy%20me%20a%20coffee-ernestdefoe-orange)](https://buymeacoffee.com/ernestdefoe)
