<?php

namespace ErnestDefoe\Callboard\Api;

use ErnestDefoe\Callboard\Integration\SkillSuggestions;
use ErnestDefoe\Callboard\Settings;
use ErnestDefoe\Callboard\Skill;
use ErnestDefoe\Callboard\SkillAdmin;
use Flarum\Api\Context;
use Flarum\Api\Endpoint;
use Flarum\Api\Resource\AbstractDatabaseResource;
use Flarum\Api\Schema;
use Flarum\Api\Sort\SortColumn;
use Illuminate\Database\Eloquent\Builder;
use Tobyz\JsonApiServer\Context as OriginalContext;

/**
 * Skills (callboard-skills): the picker's autocomplete (`filter[q]`, skills in
 * use, most used first, with Dossier's approved names as `meta.suggestions`
 * when Dossier is enabled) and the admin's list, where a skill is renamed
 * (into an existing name: merged) or deleted.
 *
 * @extends AbstractDatabaseResource<Skill>
 */
class SkillResource extends AbstractDatabaseResource
{
    public function __construct(
        private readonly SkillSuggestions $suggestions,
        private readonly SkillAdmin $admin,
    ) {
    }

    public function type(): string
    {
        return 'callboard-skills';
    }

    public function model(): string
    {
        return Skill::class;
    }

    public function scope(Builder $query, OriginalContext $context): void
    {
        if (! $context->getActor()->hasPermission(Settings::VIEW)) {
            $query->whereIn('callboard_skills.id', []);
        }
    }

    public function endpoints(): array
    {
        return [
            Endpoint\Index::make()
                ->paginate(10, 100)
                ->defaultSort('-useCount')
                ->meta([
                    Schema\Arr::make('suggestions')->get(fn (Context $context) => $this->suggestionsFor($context)),
                ]),
            Endpoint\Update::make()
                ->admin(),
            Endpoint\Delete::make()
                ->admin(),
        ];
    }

    public function sorts(): array
    {
        return [SortColumn::make('useCount'), SortColumn::make('name')];
    }

    public function updating(object $model, OriginalContext $context): ?object
    {
        /** @var Skill $model */
        return $model->isDirty('name') ? $this->admin->rename($model) : $model;
    }

    public function updated(object $model, OriginalContext $context): ?object
    {
        /** @var Skill $model */
        $this->admin->reindex($model);

        return $model;
    }

    public function deleting(object $model, OriginalContext $context): void
    {
        /** @var Skill $model */
        $this->admin->forgetting($model);
    }

    public function deleted(object $model, OriginalContext $context): void
    {
        /** @var Skill $model */
        $this->admin->forgotten($model);
    }

    public function fields(): array
    {
        return [
            Schema\Str::make('name')->writable()->minLength(1)->maxLength(Skill::MAX_NAME)
                ->set(fn (Skill $s, string $value) => $s->name = Skill::clean($value)),
            Schema\Str::make('slug'),
            Schema\Integer::make('useCount')->property('use_count'),
        ];
    }

    /** @return list<string> Dossier's names for what was typed, those not already listed first. */
    private function suggestionsFor(Context $context): array
    {
        $typed = $context->request->getQueryParams()['filter']['q'] ?? '';

        return is_string($typed) && trim($typed) !== '' ? $this->suggestions->matching(trim($typed), 8) : [];
    }
}
