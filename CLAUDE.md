# Callboard: working rules

- **Commit straight to `main` and push. Never open a pull request on this repo.** Commit subjects are conventional (`feat:`, `fix:`); the release drafter bumps from the subject.
- `js/dist` is committed and is what forums load. After any change under `js/src` or `less/pages.less`, run `npm run build` in `js/` (from a fresh `npm ci`) and commit the bundle; CI fails if it is stale.
- Publishing a release is Ernest's click. Nothing is announced until he says so. Every change goes to the Command Center for review first. New extension: dev + showcase.ernestdefoe.online only until Ernest has tested it.
- Scope and decisions: `~/github/scopes/collabboard/SCOPE.md`; mockup https://claude.ai/artifact/FFndJiFyW7RZXQj51sm4ox. Idea: mabioca, edonline d/289 post 2229 (thanks line `@"mabioca"#e2229`).

## Design rules that exist for a reason

- **One read rule per model.** `Access\ScopePostVisibility` (view permission; hidden posts for their author and moderators) and `Access\ScopeInterestVisibility` (the member, the post's author, moderators; with `public_interest` on, also everyone who sees the post, for requests not declined). A request's **note** is a separate rule, `InterestPolicy::read`, and never goes public. No email is ever in a payload, alert or mail body.
- **"Active" is worked out when the board is read** (`Post::scopeActive`, `StateFilter`): open or in discussion and not past `expires_at`. Nothing takes expired posts down; `callboard:remind` (daily) only sends the "ends soon" alert, once per end date (`expiry_notified_at`).
- **Search never uses a leading wildcard.** `callboard_post_words` holds each post's lower-case words (title, summary, skills); `filter[q]` matches typed words as prefixes there. Rewritten on save (`PostWord::index`/`indexMany`).
- **Counters are recounted, never incremented** (`Counts`: one grouped count + one CASE update). A skill no post uses is deleted, so the picker only offers skills in use.
- **Dependent rows are deleted explicitly** (`Post::forget`): SQLite forums don't enforce foreign keys.
- **The linked discussion** is started by the `DiscussionWanted` event's listener, not from the resource: `Discussions` needs core's `JsonApi`, which builds every resource, PostResource included (injecting it there loops the container forever). It goes through core's discussion endpoint as the author, so tags and permissions apply.
- **PostgreSQL**: a caught unique-key error still aborts the request's transaction. Check first (`exists()`), keep the unique key only as the race guard.
- **Batching**: `Api\Batch` (static WeakMap keyed by the request) loads the viewer's own requests, linked discussions and Garage cards once per page. Fields that would need a query per row (skills, policies on requests) are shown only on Callboard's own endpoints, not when a post or request is a notification's subject.
- **Bridges** are `Extend\Conditional`: `Features` flags (tags, messages, garage, corkboard) and readers that replace empty defaults (`Integration\Builds` → `GarageBuilds`, `Integration\SkillSuggestions` → `DossierSkills`). Callboard never writes Garage's, Corkboard's or Dossier's tables: Garage builds and team invites go through Garage's own API from the browser, Corkboard's "Add to a board" is Corkboard's own window on the linked discussion.
- **Settings** have their defaults in extend.php (string literals) and are read without fallbacks. The discussion tag is stored as the admin select's key (`t12`).
- **Front end**: forum.js wires routes, nav, profile tab and notifications only; the pages and windows are ONE lazy chunk (`components/index.ts`), the page styles their own chunk (`less/pages.less` → `generated/pagesCss.ts`). Colours come from Flarum's CSS properties or the note palette (light + dark) in pages.less; link rules are prefixed `html:not(#x-hi)`.
- 🚨 A modal that navigates away calls `app.modal.close()` first. The post form's Stream is `title_` (a `title` field would shadow the modal's `title()`).

## Testing

- `touch /tmp/cb_test.sqlite && DB_DRIVER=sqlite DB_DATABASE=/tmp/cb_test.sqlite DB_PREFIX=cb_ composer test:setup && composer test` (prefixed SQLite), then `~/github/scopes/callboard/dbtests.sh` (MySQL `dev_` + PostgreSQL in Docker; prints the driver). `composer analyse:phpstan`.
- `cd js && npm ci && npm run check-typings && npm run build && npm run format-check`.
