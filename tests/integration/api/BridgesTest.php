<?php

namespace ErnestDefoe\Callboard\Tests\integration\api;

use ErnestDefoe\Callboard\Tests\integration\CallboardTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Dossier's approved skills are suggested by Dossier's own slug rule (multi-word and
 * punctuated names too); unapproved ones never.
 */
class BridgesTest extends CallboardTestCase
{
    protected array $enable = ['ernestdefoe-dossier', 'ernestdefoe-callboard'];

    protected function data(): array
    {
        return [
            'dossier_skills' => [
                // Ids and names clear of Dossier's own seeded catalogue.
                ['id' => 9001, 'name' => 'Weaving design', 'slug' => \Ernestdefoe\Dossier\Skill::slugFor('Weaving design'), 'approved' => 1],
                ['id' => 9002, 'name' => 'Zork.js', 'slug' => \Ernestdefoe\Dossier\Skill::slugFor('Zork.js'), 'approved' => 1],
                ['id' => 9003, 'name' => 'Weavers club', 'slug' => \Ernestdefoe\Dossier\Skill::slugFor('Weavers club'), 'approved' => 0],
            ],
        ];
    }

    /** @return list<string> */
    private function suggestions(string $q): array
    {
        [$status, $body] = $this->call('GET', '/api/callboard-skills', 2, null, ['filter' => ['q' => $q]]);
        $this->assertSame(200, $status, json_encode($body));

        return $body['meta']['suggestions'] ?? [];
    }

    #[Test]
    public function dossier_skills_are_suggested_by_their_own_slugs()
    {
        $this->assertSame(['Weaving design'], $this->suggestions('weaving d'));
        $this->assertSame(['Zork.js'], $this->suggestions('Zork.'));
        $this->assertSame(['Weaving design'], $this->suggestions('weav'), 'unapproved skills are never suggested');
    }
}
