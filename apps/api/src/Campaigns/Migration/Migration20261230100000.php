<?php

declare(strict_types=1);

namespace App\Campaigns\Migration;

use App\Campaigns\Persistence\StoredTagNames;
use App\Shared\Migration\Migration;

final readonly class Migration20261230100000 implements Migration
{
    private const array ENGLISH_NAMES = [
        'APPORTEUR' => 'REFERRAL_PARTNER',
        'ESN' => 'IT_SERVICES_FIRM',
        'EDITEUR' => 'SOFTWARE_VENDOR',
        'FINAL' => 'END_CLIENT',
        'CABINET_RECRUTEMENT' => 'RECRUITING_FIRM',
        'PORTAGE' => 'EMPLOYER_OF_RECORD',
        'PARTENAIRE' => 'PARTNER',
        'DECIDEUR' => 'DECISION_MAKER',
        'RH' => 'HR',
        'ACHATS' => 'PROCUREMENT',
        'ANCIEN_COLLEGUE' => 'FORMER_COLLEAGUE',
        'RECOMMANDE' => 'REFERRED',
        'IA' => 'AI',
    ];

    public function __construct(private StoredTagNames $tagNames)
    {
    }

    public function version(): string
    {
        return '20261230100000';
    }

    public function context(): string
    {
        return 'campaigns';
    }

    public function description(): string
    {
        return 'Write in English the predefined tags stored in French';
    }

    public function migrate(): void
    {
        $this->tagNames->rename(self::ENGLISH_NAMES);
    }
}
