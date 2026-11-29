import { Link } from '@tanstack/react-router'
import { CopyCheck } from 'lucide-react'
import { type ReactNode, useId } from 'react'
import { useTranslation } from 'react-i18next'
import { Alert, AlertDescription, AlertTitle } from '@/shared/ui/alert'
import { possibleDuplicateLinkStyle } from '@/shared/ui/possible-duplicates-note'
import {
  type Identification,
  type OrganizationClues,
  type PersonClues,
  useOrganizationIdentification,
  usePersonIdentification,
} from '../identification'

type Candidate = Identification['candidates'][number]

/** The organizations of the account that the one being typed may be, each with a link to open it instead. */
export function AlreadyKnownOrganization({ clues }: { clues: OrganizationClues }) {
  const { t } = useTranslation()

  return (
    <AlreadyInYourBase
      identification={useOrganizationIdentification(clues)}
      explanations={{
        known: t('organizations.alreadyKnown.known'),
        toConfirm: t('organizations.alreadyKnown.toConfirm'),
      }}
      linkTo={(candidate) => (
        <Link
          to="/organizations/$organizationId"
          params={{ organizationId: candidate.id }}
          className={possibleDuplicateLinkStyle}
        >
          {candidate.name}
        </Link>
      )}
    />
  )
}

/** The contacts of the account that the person being typed may be, each with a link to open their card instead. */
export function AlreadyKnownContact({ clues }: { clues: PersonClues }) {
  const { t } = useTranslation()

  return (
    <AlreadyInYourBase
      identification={usePersonIdentification(clues)}
      explanations={{
        known: t('contacts.alreadyKnown.known'),
        toConfirm: t('contacts.alreadyKnown.toConfirm'),
      }}
      linkTo={(candidate) => (
        <Link
          to="/contacts/$contactId"
          params={{ contactId: candidate.id }}
          className={possibleDuplicateLinkStyle}
        >
          {candidate.name}
        </Link>
      )}
    />
  )
}

/** « Déjà dans votre base ? »: it warns without blocking the creation, and shows nothing for what is new. */
function AlreadyInYourBase({
  identification,
  explanations,
  linkTo,
}: {
  identification: Identification | undefined
  explanations: Record<'known' | 'toConfirm', string>
  linkTo: (candidate: Candidate) => ReactNode
}) {
  const { t } = useTranslation()
  const title = useId()

  if (!identification || identification.status === 'new') {
    return null
  }

  return (
    <Alert role="note" aria-labelledby={title} className="border-warning bg-warning/15">
      <CopyCheck className="text-warning" aria-hidden />
      <AlertTitle id={title}>{t('common.alreadyKnown')}</AlertTitle>
      <AlertDescription>
        <p>{explanations[identification.status]}</p>
        <ul className="grid gap-2">
          {identification.candidates.map((candidate) => (
            <li key={candidate.id}>{linkTo(candidate)}</li>
          ))}
        </ul>
      </AlertDescription>
    </Alert>
  )
}
