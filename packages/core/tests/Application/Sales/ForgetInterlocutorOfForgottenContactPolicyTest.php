<?php

declare(strict_types=1);

namespace Tests\Core\Application\Sales;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\PersonalData\Contract\Event\ContactForgotten;
use Prospecter\Core\Sales\Application\Opportunity\ForgetInterlocutorOfForgottenContact\ForgetInterlocutorOfForgottenContact;
use Prospecter\Core\Sales\Application\Policy\ForgetInterlocutorOfForgottenContactPolicy;
use Prospecter\Core\Sales\Application\Port\OpportunitiesOfInterlocutorRetriever;
use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * When PersonalData forgets a contact, each opportunity that names it as its interlocutor gets its command (ADR 0041,
 * 0243).
 */
final class ForgetInterlocutorOfForgottenContactPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string MEMBER = '01960000-0000-7000-8000-000000000002';
    private const string CONTACT = '01960000-0000-7000-8000-000000000003';
    private const string OPPORTUNITY = '01960000-0000-7000-8000-000000000004';
    private const string AT = '2026-12-14 16:30 UTC';

    public function testEachOpportunityOfTheForgottenContactGetsItsCommand(): void
    {
        $this->assertEquals(
            [self::OPPORTUNITY => new ForgetInterlocutorOfForgottenContact(self::ACCOUNT, self::OPPORTUNITY, self::CONTACT, new \DateTimeImmutable(self::AT))],
            new ForgetInterlocutorOfForgottenContactPolicy($this->naming(self::CONTACT, [self::OPPORTUNITY]))(new ContactForgotten(self::ACCOUNT, self::MEMBER, self::CONTACT, new \DateTimeImmutable(self::AT))),
        );
    }

    /**
     * @param list<string> $opportunities
     */
    private function naming(string $contact, array $opportunities): OpportunitiesOfInterlocutorRetriever
    {
        return new readonly class($contact, $opportunities) implements OpportunitiesOfInterlocutorRetriever {
            /**
             * @param list<string> $opportunities
             */
            public function __construct(private string $contact, private array $opportunities)
            {
            }

            public function naming(AccountId $accountId, ContactId $interlocutor): array
            {
                return $interlocutor->value === $this->contact ? $this->opportunities : [];
            }
        };
    }
}
