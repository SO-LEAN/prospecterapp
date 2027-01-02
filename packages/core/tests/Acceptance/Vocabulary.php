<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance;

use Behat\Gherkin\Node\TableNode;
use Prospecter\Core\Accounts\Domain\Model\Account;
use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\PersonalData\Domain\Model\Person;
use Prospecter\Core\PersonalData\Domain\Model\PersonName;
use Prospecter\Core\Prospecting\Domain\Model\ContactPresence;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Website;
use Prospecter\Core\SharedKernel\Application\Response\ExternalLink;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Contact\PhoneNumber;
use Prospecter\Core\SharedKernel\Domain\File\File;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Identity\Uuid;
use Prospecter\Core\SharedKernel\Domain\Link\Designated;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReference;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReferences;
use Prospecter\Core\SharedKernel\Domain\Location\GeoPoint;
use Tests\Core\Double\StateOf;

/**
 * The scenarios' words: the Gherkin tables' French labels, how they become value objects, and how they describe the
 * stored aggregates. So every feature speaks the same language.
 */
final class Vocabulary
{
    /** The intentions by name, whatever the aggregate. The same intention has the same words everywhere. */
    private const array INTENTS = [
        'ReviseLegalIdentity' => 'réviser l\'identité',
        'ReviseFromDirectory' => 'mettre à jour depuis l\'annuaire',
        'ChangeContactDetails' => 'changer les coordonnées',
        'Relocate' => 'déménager',
        'WriteObservations' => 'écrire des observations',
        'AttachToHolding' => 'rattacher à une holding',
        'DetachFromHolding' => 'détacher de la holding',
        'ChangeLogo' => 'changer le logo',
        'RemoveLogo' => 'retirer le logo',
        'RequireTwoFactor' => 'exiger la double authentification',
        'StopRequiringTwoFactor' => 'ne plus exiger la double authentification',
        'Rename' => 'changer le nom',
        'ChangePicture' => 'changer la photo',
        'ChangeJobTitle' => 'changer la fonction',
        'ChangeTitle' => 'changer la civilité',
        'Forget' => 'effacer la fiche',
        'AddContact' => 'rattacher un contact',
        'RemoveContact' => 'retirer un contact',
        'StopProspecting' => 'arrêter de prospecter',
        'SearchByText' => 'chercher par texte',
        'Collect' => 'enregistrer un contact',
        'RecognizeCaller' => 'reconnaître un appelant',
        'ViewTimeline' => 'consulter la timeline',
        'LogExchange' => 'noter un échange',
        'PlanExchange' => 'planifier un échange',
        'CorrectExchange' => 'corriger l\'échange',
        'CorrectText' => 'corriger le texte',
        'CorrectVenue' => 'corriger le lieu ou le lien',
        'Redact' => 'rendre conforme',
        'EraseExchange' => 'supprimer l\'échange',
        'AttachFile' => 'joindre un fichier',
        'RemoveAttachment' => 'retirer une pièce jointe',
        'MarkExchangeDone' => 'marquer fait',
        'MarkExchangeMissed' => 'marquer manqué',
        'MoveExchange' => 'déplacer',
        'MoveExchangeBack' => 'remettre à son ancien moment',
        'CancelExchange' => 'annuler',
        'ReviseToDo' => 'modifier l\'action',
        'TickOffToDo' => 'cocher l\'action',
        'UntickToDo' => 'décocher l\'action',
        'EraseToDo' => 'supprimer l\'action',
        'Complete' => 'compléter',
        'RegisterAMember' => 'inscrire un membre',
        'ChangeAMembersRoles' => 'changer ses rôles',
        'RemoveAMember' => 'le retirer',
        'ResetASecondFactor' => 'réinitialiser son second facteur',
        'Accept' => 'accepter',
        'Attach' => 'rattacher à un compte',
        'Refuse' => 'refuser',
        'Freeze' => 'geler',
        'SignUpAgain' => 's\'inscrire de nouveau',
    ];

    private const string MOMENT = 'Y-m-d H:i';

    /** The channels as a table names them, keyed by their value in the requests. */
    private const array CHANNELS = [
        'Appel' => 'call',
        'SMS' => 'sms',
        'E-mail' => 'email',
        'LinkedIn' => 'linkedIn',
        'Malt' => 'malt',
        'Rendez-vous' => 'meeting',
        'Visio' => 'videoCall',
        'Autre' => 'other',
    ];

    /** The channels as a sentence names an exchange through them. */
    private const array EXCHANGES = [
        'un appel' => 'call',
        'un SMS' => 'sms',
        'un e-mail' => 'email',
        'un message LinkedIn' => 'linkedIn',
        'un message Malt' => 'malt',
        'un rendez-vous' => 'meeting',
        'une visio' => 'videoCall',
    ];

    /** The known sources as a sentence names them, keyed by their value. */
    private const array SOURCES = [
        'LinkedIn' => 'linkedInProfile',
        'LinkedIn entreprise' => 'linkedInCompany',
        'Malt' => 'malt',
        'Welcome to the Jungle' => 'welcomeToTheJungle',
    ];

    private const array STATUSES = [
        'À venir' => 'planned',
        'Fait' => 'done',
        'Manqué' => 'missed',
        'Annulé' => 'cancelled',
    ];

    /** An organization's prospecting status, as the list words it. */
    private const array PROSPECTING_STATUSES = [
        'Jamais contactée' => 'neverContacted',
        'Contactée' => 'contacted',
        'En conversation' => 'inConversation',
        'Cliente' => 'client',
    ];

    /** A temperature, by the colour that shows it. */
    private const array TEMPERATURES = [
        'rouge' => 'hot',
        'orange' => 'warm',
        'jaune' => 'mild',
        'bleu clair' => 'cool',
        'bleu foncé' => 'cold',
        'gris' => 'none',
    ];

    /** A contact's prospecting status, as a list of contacts words it. */
    private const array CONTACT_PROSPECTING_STATUSES = [
        'Jamais contacté' => 'neverContacted',
        'Contacté' => 'contacted',
        'En conversation' => 'inConversation',
    ];

    private const array CANCELLERS = [
        'moi' => 'prospector',
        'le contact' => 'contact',
    ];

    private const array DIRECTIONS = [
        'reçu' => 'inbound',
        'envoyé' => 'outbound',
    ];

    private const string FRENCH_MOMENT = 'd/m/Y H:i';

    /** The roles a member works with, as an administrator gives them. */
    private const array ROLES = [
        'prospecteur' => 'ROLE_PROSPECTOR',
        'données personnelles' => 'ROLE_PERSONAL_DATA',
        'administrateur' => 'ROLE_ADMIN',
    ];

    /** The languages as a sentence names them, by their code. */
    private const array LANGUAGES = [
        'français' => 'fr',
        'anglais' => 'en',
    ];

    /** The titles as a table names them, by their value in the requests. */
    private const array TITLES = [
        'Madame' => 'ms',
        'Monsieur' => 'mr',
        'inconnue' => 'x',
    ];

    private const array LABELS = [
        'raison sociale', 'forme juridique', 'type', 'SIRET', 'e-mail', 'téléphone', 'langue', 'liens', 'site web',
        'rue', 'code postal', 'ville', 'pays', 'observations', 'holding', 'prénom', 'nom', 'fonction', 'rôles', 'Civilité',
        'e-mail de connexion',
    ];

    /**
     * A table with a label and its value on each row.
     *
     * @return array<string, string>
     */
    public static function rows(TableNode $table): array
    {
        return array_map(
            static fn (array|string $value): string => is_string($value) ? $value : throw new \UnexpectedValueException('A row gives one value to its label: '.implode(' | ', $value)),
            $table->getRowsHash(),
        );
    }

    /**
     * @param array<string, string> $table
     *
     * @return array<string, string|null> every known label, null when left out or empty
     */
    public static function values(array $table): array
    {
        $unknown = array_diff(array_keys($table), self::LABELS);
        Expect::that([] === $unknown, 'Unknown labels: '.implode(', ', $unknown));

        return array_merge(
            array_fill_keys(self::LABELS, null),
            array_map(static fn (string $value): ?string => '' === $value ? null : $value, $table),
        );
    }

    /**
     * @param list<string> $intents the intentions' names, as the use cases return them
     *
     * @return list<string>
     */
    public static function describeIntents(array $intents): array
    {
        return array_map(static fn (string $intent): string => self::INTENTS[$intent], $intents);
    }

    /**
     * A title left out is unknown. A title that the scenarios do not know is given as it is written, so that the use
     * case refuses it.
     */
    public static function title(?string $label): string
    {
        return null === $label ? self::TITLES['inconnue'] : self::TITLES[$label] ?? $label;
    }

    public static function describeTitle(string $title): string
    {
        return (string) array_search($title, self::TITLES, true);
    }

    /**
     * @param array<string, string|null> $values
     */
    public static function legalIdentity(array $values): LegalIdentity
    {
        return new LegalIdentity($values['raison sociale'], $values['forme juridique'], $values['type']);
    }

    /**
     * @param array<string, string|null> $values
     */
    public static function contactDetails(array $values): ContactDetails
    {
        return new ContactDetails(Email::orNone($values['e-mail']), PhoneNumber::orNone($values['téléphone']), $values['langue']);
    }

    /**
     * @param array<string, string|null> $values
     *
     * @return list<string> the links' addresses, separated by spaces
     */
    public static function links(array $values): array
    {
        return null === $values['liens'] ? [] : self::split('/\s+/', $values['liens']);
    }

    /**
     * @return list<string>
     */
    public static function split(string $pattern, string $text): array
    {
        return preg_split($pattern, $text) ?: throw new \UnexpectedValueException(sprintf('"%s" does not split by %s', $text, $pattern));
    }

    /**
     * A known source's value, as a sentence names it.
     */
    public static function source(string $label): string
    {
        return self::SOURCES[$label] ?? throw new \LogicException(sprintf('Unknown source "%s"', $label));
    }

    /**
     * @param array<string, string|null> $values
     */
    public static function personReferences(array $values): ExternalReferences
    {
        return ExternalReferences::designating(self::links($values), Designated::Person);
    }

    /**
     * The links' addresses, separated by spaces.
     *
     * @param list<ExternalLink> $links
     */
    public static function describeLinks(array $links): string
    {
        return implode(' ', array_map(static fn (ExternalLink $link): string => $link->address, $links));
    }

    /**
     * @param array<string, string|null> $values
     */
    public static function address(array $values): ?Address
    {
        $address = new Address($values['rue'], $values['code postal'], $values['ville'], $values['pays']);

        return $address->isEmpty() ? null : $address;
    }

    /**
     * @return list<string> the roles named, comma separated, as the use cases take them
     */
    public static function roles(?string $roles): array
    {
        $labels = null === $roles ? [] : array_map(trim(...), explode(',', $roles));

        return array_map(static fn (string $label): string => self::ROLES[$label] ?? throw new \LogicException(sprintf('Unknown role "%s"', $label)), $labels);
    }

    /**
     * @param array<string, string|null> $values
     */
    public static function personName(array $values): PersonName
    {
        return new PersonName($values['prénom'], $values['nom']);
    }

    /**
     * What a scenario can say about a stored organization, keyed by label.
     *
     * @param \Closure(Uuid): string $nameOf
     *
     * @return array<string, string>
     */
    public static function describeOrganization(Organization $organization, \Closure $nameOf, MemberId $me): array
    {
        $identity = StateOf::the($organization)->object('legalIdentity', LegalIdentity::class);
        $contact = $organization->contactDetails();
        $address = StateOf::the($organization)->objectOrNull('address', Address::class);

        return [
            'raison sociale' => (string) $identity->corporateName,
            'forme juridique' => (string) $identity->form,
            'type' => (string) $identity->type,
            'SIRET' => (string) $identity->siret?->value,
            'e-mail' => (string) $contact->email,
            'téléphone' => (string) $contact->phoneNumber?->international(),
            'langue' => (string) $contact->language,
            'liens' => implode(' ', array_map(static fn (ExternalReference $reference): string => $reference->address, StateOf::the($organization)->object('references', ExternalReferences::class)->all())),
            'site web' => (string) StateOf::the($organization)->objectOrNull('website', Website::class),
            'domaine du site' => (string) StateOf::the($organization)->objectOrNull('website', Website::class)?->domain(),
            'rue' => (string) $address?->street,
            'code postal' => (string) $address?->postalCode,
            'ville' => (string) $address?->city,
            'pays' => (string) $address?->country,
            'observations' => (string) StateOf::the($organization)->stringOrNull('observations'),
            'position' => self::describeGeoPoint(StateOf::the($organization)->objectOrNull('geoPoint', GeoPoint::class)),
            'logo' => self::describeFile(StateOf::the($organization)->objectOrNull('logo', File::class)),
            'holding' => null === StateOf::the($organization)->objectOrNull('holdingId', OrganizationId::class) ? '' : $nameOf(StateOf::the($organization)->objectOrNull('holdingId', OrganizationId::class)),
            'compte' => $nameOf($organization->accountId()),
            'saisie par' => StateOf::the($organization)->object('createdBy', MemberId::class)->equals($me) ? 'moi' : 'un autre membre',
            'créée le' => self::describeMoment(StateOf::the($organization)->object('createdAt', \DateTimeImmutable::class)),
            'modifiée le' => self::describeMoment(StateOf::the($organization)->object('modifiedAt', \DateTimeImmutable::class)),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function describeAccount(Member $me, Account $account, Person $myPerson): array
    {
        return [
            'prénom' => (string) StateOf::the($myPerson)->object('name', PersonName::class)->firstName,
            'nom' => (string) StateOf::the($myPerson)->object('name', PersonName::class)->lastName,
            'e-mail' => (string) $myPerson->contactDetails()->email,
            'téléphone' => (string) $myPerson->contactDetails()->phoneNumber?->international(),
            'langue' => (string) $myPerson->contactDetails()->language,
            'liens' => self::describeLinks(ExternalLink::allOf($myPerson->references())),
            'photo' => self::describeFile(StateOf::the($myPerson)->objectOrNull('picture', File::class)),
            'raison sociale de mon organisation' => (string) StateOf::the($account)->object('legalIdentity', LegalIdentity::class)->corporateName,
            'forme juridique de mon organisation' => (string) StateOf::the($account)->object('legalIdentity', LegalIdentity::class)->form,
            'langue de mon organisation' => (string) StateOf::the($account)->object('contactDetails', ContactDetails::class)->language,
            'rue de mon organisation' => (string) StateOf::the($account)->objectOrNull('address', Address::class)?->street,
            'ville de mon organisation' => (string) StateOf::the($account)->objectOrNull('address', Address::class)?->city,
            'position de mon organisation' => self::describeGeoPoint(StateOf::the($account)->objectOrNull('geoPoint', GeoPoint::class)),
            'logo de mon organisation' => self::describeFile(StateOf::the($account)->objectOrNull('logo', File::class)),
            'double authentification exigée' => StateOf::the($account)->bool('twoFactorRequired') ? 'oui' : 'non',
            'mon profil modifié le' => self::describeMoment(StateOf::the($myPerson)->object('modifiedAt', \DateTimeImmutable::class)),
            'mon organisation modifiée le' => self::describeMoment(StateOf::the($account)->object('modifiedAt', \DateTimeImmutable::class)),
        ];
    }

    public static function describeGeoPoint(?GeoPoint $geoPoint): string
    {
        return self::describePosition($geoPoint?->longitude, $geoPoint?->latitude);
    }

    public static function describePosition(?float $longitude, ?float $latitude): string
    {
        return null === $longitude || null === $latitude ? 'aucune' : sprintf('%s, %s', $longitude, $latitude);
    }

    public static function describeMoment(\DateTimeImmutable $moment): string
    {
        return $moment->format(self::MOMENT);
    }

    /**
     * A moment as a French sentence says it: "18/10/2026 à 19h00", or as a table writes it: "18/10/2026 19:00".
     */
    public static function frenchMoment(string $moment): \DateTimeImmutable
    {
        $written = (string) preg_replace('/^(\S+) à (\d{1,2})h(\d{2})$/', '$1 $2:$3', $moment);

        return \DateTimeImmutable::createFromFormat('!'.self::FRENCH_MOMENT, $written) ?: throw new \LogicException(sprintf('"%s" is no moment', $moment));
    }

    public static function describeFrenchMoment(\DateTimeImmutable $moment): string
    {
        return $moment->format(self::FRENCH_MOMENT);
    }

    /**
     * A day as a table writes it: "20/11/2026" for "2026-11-20".
     */
    public static function describeFrenchDay(string $day): string
    {
        return (\DateTimeImmutable::createFromFormat('!Y-m-d', $day) ?: throw new \LogicException(sprintf('"%s" is no day', $day)))->format('d/m/Y');
    }

    /**
     * Whether an exchange's contact still belongs to the timeline's organization, was removed from it, or was
     * forgotten. Nothing for the organization itself.
     */
    public static function describeContactPresence(?string $presence): string
    {
        return match (null === $presence ? null : ContactPresence::from($presence)) {
            ContactPresence::Present => 'présent',
            ContactPresence::Removed => 'retiré',
            ContactPresence::Forgotten => 'effacé',
            null => '',
        };
    }

    public static function describeYesOrNo(bool $answer): string
    {
        return $answer ? 'oui' : 'non';
    }

    /**
     * The mailbox that an exchange was imported from, as the member knows it. Nothing for a logged exchange.
     */
    public static function describeProvenance(?string $provider): string
    {
        return match ($provider) {
            null => '',
            'google' => 'Gmail',
            default => $provider,
        };
    }

    public static function describeBadge(bool $createdByAnAI): string
    {
        return $createdByAnAI ? 'MCP' : '';
    }

    /**
     * How a contact is reached, as PersonalData's facts say it: "téléphone, mobile".
     */
    public static function describeReach(?bool $email, ?bool $phone, ?bool $mobile, ?bool $linkedIn): string
    {
        return implode(', ', array_keys(array_filter(['e-mail' => $email, 'téléphone' => $phone, 'mobile' => $mobile, 'LinkedIn' => $linkedIn])));
    }

    /**
     * Who did something and when, as a sentence says it: "le 15/10/2026 à 14:35 par Michel".
     */
    public static function describeDoneBy(\DateTimeImmutable $at, string $by): string
    {
        return sprintf('le %s à %s par %s', $at->format('d/m/Y'), $at->format('H:i'), $by);
    }

    public static function channel(string $label): string
    {
        return self::CHANNELS[$label] ?? throw new \LogicException(sprintf('No channel "%s"', $label));
    }

    public static function language(string $name): string
    {
        return self::LANGUAGES[$name] ?? throw new \LogicException(sprintf('No language "%s"', $name));
    }

    public static function describeChannel(string $channel): string
    {
        return (string) array_search($channel, self::CHANNELS, true);
    }

    /**
     * The channel that "un appel" or "un SMS" names.
     */
    public static function channelOfAnExchange(string $exchange): string
    {
        return self::EXCHANGES[$exchange] ?? throw new \LogicException(sprintf('No channel for "%s"', $exchange));
    }

    public static function prospectingStatus(string $label): string
    {
        return self::PROSPECTING_STATUSES[$label] ?? throw new \LogicException(sprintf('No prospecting status "%s"', $label));
    }

    public static function describeProspectingStatus(?string $status): string
    {
        return null === $status ? 'aucun' : (string) array_search($status, self::PROSPECTING_STATUSES, true);
    }

    public static function temperature(string $label): string
    {
        return self::TEMPERATURES[$label] ?? throw new \LogicException(sprintf('No temperature "%s"', $label));
    }

    public static function describeTemperature(?string $temperature): string
    {
        return null === $temperature ? 'aucune' : (string) array_search($temperature, self::TEMPERATURES, true);
    }

    public static function contactProspectingStatus(string $label): string
    {
        return self::CONTACT_PROSPECTING_STATUSES[$label] ?? throw new \LogicException(sprintf('No prospecting status "%s" for a contact', $label));
    }

    public static function describeContactProspectingStatus(string $status): string
    {
        return array_search($status, self::CONTACT_PROSPECTING_STATUSES, true) ?: $status;
    }

    public static function describeStatus(string $status): string
    {
        return (string) array_search($status, self::STATUSES, true);
    }

    /**
     * Who called a cancelled exchange off. Nothing when the scenario does not say.
     */
    public static function describeCanceller(?string $canceller): string
    {
        return (string) array_search($canceller, self::CANCELLERS, true);
    }

    /**
     * "30 min", "1 h", "1 h 30". Nothing for an exchange logged after it happened.
     */
    public static function describeDuration(?int $minutes): string
    {
        return match (true) {
            null === $minutes => '',
            $minutes < 60 => sprintf('%d min', $minutes),
            0 === $minutes % 60 => sprintf('%d h', intdiv($minutes, 60)),
            default => sprintf('%d h %02d', intdiv($minutes, 60), $minutes % 60),
        };
    }

    /**
     * "30 minutes", "1 heure", "9 heures": a duration in minutes.
     */
    public static function minutes(string $duration): int
    {
        preg_match('/^(?<count>\d+) (?<unit>minutes?|heures?)$/', $duration, $parts) ?: throw new \LogicException(sprintf('"%s" is no duration', $duration));

        return (int) $parts['count'] * (str_starts_with($parts['unit'], 'heure') ? 60 : 1);
    }

    public static function direction(string $label): string
    {
        return self::DIRECTIONS[$label] ?? throw new \LogicException(sprintf('No direction "%s"', $label));
    }

    public static function describeDirection(string $direction): string
    {
        return (string) array_search($direction, self::DIRECTIONS, true);
    }

    /**
     * A stored file as the scenarios name it: "acme.png (png, 2048 octets)", or "aucun".
     */
    public static function describeFile(?File $file): string
    {
        return $file ? sprintf('%s (%s, %d octets)', basename($file->url), $file->extension, $file->size) : 'aucun';
    }
}
