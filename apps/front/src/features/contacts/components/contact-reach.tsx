import { Mail, Phone } from 'lucide-react'
import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { telUrl } from '@/shared/lib/format'
import { Button } from '@/shared/ui/button'
import { LinkedInLogo } from '@/shared/ui/linkedin-logo'
import { type ContactInList, fullNameOf } from '../queries'

type Reachable = Pick<ContactInList, 'name' | 'contactDetails' | 'masked'>

type Means = { kind: 'call' | 'write' | 'linkedIn'; href: string; icon: ReactNode; external: boolean }

/** The source of a person's LinkedIn profile among their links. */
export const LINKEDIN_PROFILE = 'linkedInProfile'

const ICON = 'size-4'

/** The means a member may use: none when they read the contact masked, whose details are only stars. */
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

/** The ways to reach a contact in one click, only those their details hold. */
export function ContactReach({ contact }: { contact: Reachable }) {
  const { t } = useTranslation()
  const name = fullNameOf(contact)

  return (
    <ul className="flex gap-1">
      {meansOf(contact).map(({ kind, href, icon, external }) => (
        <li key={kind}>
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
