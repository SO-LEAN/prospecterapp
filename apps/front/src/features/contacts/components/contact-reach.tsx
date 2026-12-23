import { Mail, Phone } from 'lucide-react'
import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { telUrl } from '@/shared/lib/format'
import { Button } from '@/shared/ui/button'
import { LinkedInLogo } from '@/shared/ui/linkedin-logo'
import { type ContactInList, fullNameOf } from '../queries'

type Reachable = Pick<ContactInList, 'name' | 'contactDetails' | 'masked'>

type Kind = 'call' | 'write' | 'linkedIn'

type Means = { kind: Kind; href: string; icon: ReactNode; external: boolean }

export const LINKEDIN_PROFILE = 'linkedInProfile'

const ICON = 'size-4'

/** Each means keeps its column, so that the rows' means line up. */
const COLUMN_OF: Record<Kind, string> = { call: 'col-start-1', write: 'col-start-2', linkedIn: 'col-start-3' }

/** A masked contact's details are only stars. */
function meansOf({ contactDetails, masked }: Reachable): Means[] {
  if (masked) return []
  const { phoneNumber, email, links } = contactDetails
  const profile = links.find((link) => link.source === LINKEDIN_PROFILE)

  const offered: (Means | null)[] = [
    phoneNumber
      ? {
          kind: 'call',
          href: telUrl(phoneNumber),
          icon: <Phone aria-hidden className={ICON} />,
          external: false,
        }
      : null,
    email
      ? {
          kind: 'write',
          href: `mailto:${email}`,
          icon: <Mail aria-hidden className={ICON} />,
          external: false,
        }
      : null,
    profile
      ? { kind: 'linkedIn', href: profile.address, icon: <LinkedInLogo className={ICON} />, external: true }
      : null,
  ]

  return offered.filter((means) => means !== null)
}

export function ContactReach({ contact }: { contact: Reachable }) {
  const { t } = useTranslation()
  const name = fullNameOf(contact)

  return (
    <ul className="grid grid-cols-[repeat(3,--spacing(8))] gap-1 max-md:flex">
      {meansOf(contact).map(({ kind, href, icon, external }) => (
        <li key={kind} className={COLUMN_OF[kind]}>
          <Button variant="outline" size="icon-sm" asChild>
            <a
              href={href}
              aria-label={t(`contacts.reach.${kind}`, { name })}
              {...(external && { target: '_blank', rel: 'noreferrer' })}
            >
              {icon}
            </a>
          </Button>
        </li>
      ))}
    </ul>
  )
}
