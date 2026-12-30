<?php

declare(strict_types=1);

namespace App\Me\Mcp;

use App\Me\MyAccountComposition;
use App\Me\Resource\AccountResource;
use App\Security\ToolAccess;
use App\Security\User;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * The AI has the same right to the personal data as its member (ADR 0156).
 */
final readonly class WhoAmITool
{
    public function __construct(private ToolAccess $access, private Security $security, private MyAccountComposition $myAccount)
    {
    }

    /**
     * @return array{member: string, account: ?string, readsPersonalData: bool, language: ?string}
     */
    #[McpTool(name: 'get-me', description: 'Get the Prospecter member you serve, their account, and whether they read personal data in clear. Otherwise, personal data come masked. Also gives the language they chose: fr, en, or null until they choose one.', annotations: new ToolAnnotations(readOnlyHint: true))]
    public function __invoke(): array
    {
        $account = $this->myAccount->read($this->access->member()->memberId());

        return [
            'member' => $this->fullNameIn($account),
            'account' => $account->organization->legalIdentity->corporateName,
            'readsPersonalData' => $this->security->isGranted(User::PERSONAL_DATA),
            'language' => $account->language,
        ];
    }

    private function fullNameIn(AccountResource $account): string
    {
        return implode(' ', array_filter([$account->name->firstName, $account->name->lastName]));
    }
}
