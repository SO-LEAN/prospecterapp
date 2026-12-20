<?php

declare(strict_types=1);

namespace Tests\App\Architecture;

use App\Shared\Typed;
use PHPUnit\Framework\TestCase;

/**
 * The API delivers the use cases through their requests and responses only (ADR 0035): controllers,
 * inputs, resources, presenters and security never see a class of the domain. Only the adapters that
 * implement its ports do: persistence, messaging, anticorruption layers, gateways, and the fixtures that arrange it.
 */
class DomainBehindTheApplicationTest extends TestCase
{
    private const string DOMAIN = '/^use Prospecter\\\\Core\\\\\w+\\\\Domain\\\\[\w\\\\]+;/m';

    private const array ADAPTERS = [
        'Prospecting/AntiCorruption/AccountsProspectors.php',
        'Prospecting/AntiCorruption/PersonalDataContactEmails.php',
        'Prospecting/AntiCorruption/PersonalDataFoundContacts.php',
        'Prospecting/AntiCorruption/PersonalDataKnownContacts.php',
        'Prospecting/AntiCorruption/CampaignsCampaignRecipients.php',
        'Prospecting/AntiCorruption/CampaignsCampaignNames.php',
        'Prospecting/AntiCorruption/CampaignsTaggedOrganizations.php',
        'PersonalData/AntiCorruption/ProspectingOrganizations.php',
        'PersonalData/AntiCorruption/ProspectingOrganizationsOfContacts.php',
        'PersonalData/AntiCorruption/ProspectingContactsOthersHold.php',
        'PersonalData/AntiCorruption/ProspectingContactTemperatureRanking.php',
        'PersonalData/AntiCorruption/AccountsReaders.php',
        'PersonalData/AntiCorruption/BookingBookers.php',
        'PersonalData/AntiCorruption/ProspectingOrganizationIdentifications.php',
        'Prospecting/AntiCorruption/BookingBookedAppointments.php',
        'Prospecting/AntiCorruption/SalesReportedOpportunities.php',
        'Reporting/AntiCorruption/AccountsSourceAccounts.php',
        'Reporting/AntiCorruption/ProspectingFactsFromProspecting.php',
        'Reporting/AntiCorruption/PersonalDataFactsFromPersonalData.php',
        'Reporting/AntiCorruption/SalesFactsFromSales.php',
        'Connectors/AntiCorruption/AccountsMembers.php',
        'Connectors/AntiCorruption/PersonalDataMemberFirstNames.php',
        'Connectors/AntiCorruption/ProspectingHeldExchanges.php',
        'Connectors/AntiCorruption/PersonalDataContactNames.php',
        'Connectors/AntiCorruption/PersonalDataContactCorrespondents.php',
        'Connectors/AntiCorruption/ProspectingOrganizationCorrespondents.php',
        'Connectors/AntiCorruption/PersonalDataContactAddresses.php',
        'Connectors/AntiCorruption/ProspectingOrganizationAddresses.php',
        'Campaigns/AntiCorruption/AccountsTaggers.php',
        'Campaigns/AntiCorruption/ProspectingTaggableOrganizations.php',
        'Campaigns/AntiCorruption/PersonalDataTaggableContacts.php',
        'Campaigns/AntiCorruption/AccountsTaggedAccounts.php',
        'Campaigns/AntiCorruption/ProspectingOrganizationsAndTheirContacts.php',
        'Campaigns/AntiCorruption/PersonalDataContactsReach.php',
        'Campaigns/AntiCorruption/AccountsCampaigners.php',
        'Campaigns/AntiCorruption/PersonalDataAddresseeNames.php',
        'Campaigns/AntiCorruption/ProspectingAddresseeOrganizations.php',
        'Campaigns/AntiCorruption/ProspectingCampaignExchanges.php',
        'Campaigns/AntiCorruption/ProspectingProspectingStatuses.php',
        'Booking/AntiCorruption/AccountsHosts.php',
        'Booking/AntiCorruption/PersonalDataHostPresentations.php',
        'Booking/AntiCorruption/ConnectorsConnectedCalendars.php',
        'Booking/AntiCorruption/ProspectingHostAgendas.php',
        'Booking/AntiCorruption/AccountsHolidays.php',
        'Sales/AntiCorruption/AccountsSellers.php',
        'Sales/AntiCorruption/PersonalDataContacts.php',
        'Sales/AntiCorruption/ProspectingDealOrganizations.php',
        'Sales/AntiCorruption/ProspectingInterlocutors.php',
        'Sales/AntiCorruption/ProspectingLinkableExchanges.php',
        'Sales/AntiCorruption/ProspectingOpeningExchanges.php',
        'Sales/AntiCorruption/ProspectingExchangeMoments.php',
        'Connectors/Google/GoogleProviderAccess.php',
        'Connectors/Google/GoogleCalendar.php',
        'Connectors/Google/GoogleMailbox.php',
        'Connectors/Google/GmailMessage.php',
        'Connectors/Google/GoogleTokens.php',
        'Prospecting/Directory/RechercheEntreprisesDirectory.php',
        'Accounts/SchoolCalendar/DataEducationSchoolCalendar.php',
        'Shared/GeoplateformeGeoLocation.php',
        'SignIn/CognitoLoginEmails.php',
        'SignIn/CognitoLoginEmailHolders.php',
        'SignIn/CognitoLoginEmailVerifications.php',
        'SignIn/CognitoSecondFactors.php',
        'Prospecting/Storage/PrivateStorageClient.php',
        'Demo/DemoData.php',
        'Demo/DemoSchoolHolidays.php',
    ];

    public function testOnlyTheAdaptersOfThePortsUseTheDomain(): void
    {
        $this->assertSame([], $this->deliveryFilesUsingTheDomain());
    }

    /**
     * @return list<string>
     */
    private function deliveryFilesUsingTheDomain(): array
    {
        $root = dirname(__DIR__, 2).'/src/';
        $files = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $pathname = Typed::object($file, \SplFileInfo::class)->getPathname();
            $path = substr($pathname, strlen($root));

            if (!$this->isAnAdapter($path) && preg_match(self::DOMAIN, (string) file_get_contents($pathname))) {
                $files[] = $path;
            }
        }

        sort($files);

        return $files;
    }

    private function isAnAdapter(string $path): bool
    {
        return str_contains($path, '/Persistence/') || str_contains($path, '/Messaging/') || in_array($path, self::ADAPTERS, true);
    }
}
