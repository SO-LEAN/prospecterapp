import { useQuery } from '@tanstack/react-query'
import { Building2, Plus } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import type { Link } from '@/shared/api/commands'
import { Button } from '@/shared/ui/button'
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/shared/ui/dialog'
import { Input } from '@/shared/ui/input'
import { Label } from '@/shared/ui/label'
import { useAttach } from '../mutations'
import {
  domainOf,
  organizationNamedAfter,
  organizationsFoundQuery,
  proposedOrganizationQuery,
} from '../queries'

type Props = {
  contactId: string
  name: string
  email: string | null
  open: boolean
  onClose: () => void
}

/**
 * Attaches a contact to an organization: the one that their email's domain proposes, one of mine found by a search,
 * or one created for that domain. Each organization is offered only when it links attaching a contact, and the
 * creation only when the organizations list links starting to prospect. The created one's name comes from the domain
 * and its email is at the domain. The member can change both (ADR 0146).
 */
export function AttachDialog({ contactId, name, email, open, onClose }: Props) {
  const { t } = useTranslation()
  const attach = useAttach(onClose)
  const [creating, setCreating] = useState(false)
  const organizations = useQuery({ ...organizationsFoundQuery(''), enabled: open })
  const startProspecting = organizations.data?._links.startProspecting

  return (
    <Dialog open={open} onOpenChange={(opened) => !opened && onClose()}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>
            {t('toAttach.attach')} {name}
          </DialogTitle>
        </DialogHeader>
        {creating ? (
          <CreateTheOrganization
            email={email}
            pending={attach.isPending}
            onCancel={() => setCreating(false)}
            onCreate={(corporateName, organizationEmail) =>
              attach.mutate({ contactId, startProspecting, corporateName, email: organizationEmail })
            }
          />
        ) : (
          <>
            {open && (
              <Proposed
                contactId={contactId}
                onAttach={(addContact) => attach.mutate({ contactId, addContact })}
              />
            )}
            <Search onAttach={(addContact) => attach.mutate({ contactId, addContact })} />
            {startProspecting && (
              <DialogFooter>
                <Button variant="outline" onClick={() => setCreating(true)}>
                  <Plus aria-hidden /> {t('toAttach.newOrganization')}
                </Button>
              </DialogFooter>
            )}
          </>
        )}
      </DialogContent>
    </Dialog>
  )
}

function Proposed({ contactId, onAttach }: { contactId: string; onAttach: (addContact: Link) => void }) {
  const { t } = useTranslation()
  const { data } = useQuery(proposedOrganizationQuery(contactId))
  const organization = data?.organization

  if (!organization?._links.addContact) return null
  const { addContact } = organization._links
  return (
    <Button onClick={() => onAttach(addContact)}>
      <Building2 aria-hidden /> {t('toAttach.attachTo', { name: organization.name })}
    </Button>
  )
}

/**
 * One of my organizations, found by the beginning of its name or its email. A blank search finds none, even though the
 * dialog has already read the organizations list for its link.
 */
function Search({ onAttach }: { onAttach: (addContact: Link) => void }) {
  const { t } = useTranslation()
  const [q, setQ] = useState('')
  const { data } = useQuery({ ...organizationsFoundQuery(q), enabled: q.trim() !== '' })
  const found = q.trim() === '' ? [] : (data?.items ?? [])
  const offeringToAttach = found.flatMap(({ _links, ...organization }) =>
    _links?.addContact ? [{ ...organization, addContact: _links.addContact }] : [],
  )

  return (
    <div className="space-y-2">
      <Input
        type="search"
        aria-label={t('toAttach.searchOrganization')}
        placeholder={t('toAttach.searchOrganization')}
        value={q}
        onChange={(event) => setQ(event.target.value)}
      />
      <ul className="space-y-1">
        {offeringToAttach.map((organization) => (
          <li key={organization.id}>
            <Button
              variant="ghost"
              className="w-full justify-start"
              onClick={() => onAttach(organization.addContact)}
            >
              {t('toAttach.attachTo', { name: organization.name })}
            </Button>
          </li>
        ))}
      </ul>
    </div>
  )
}

type CreateProps = {
  email: string | null
  pending: boolean
  onCancel: () => void
  onCreate: (corporateName: string, email: string) => void
}

function CreateTheOrganization({ email, pending, onCancel, onCreate }: CreateProps) {
  const { t } = useTranslation()
  const [corporateName, setCorporateName] = useState(email ? organizationNamedAfter(email) : '')
  const [organizationEmail, setOrganizationEmail] = useState(email ? `contact@${domainOf(email)}` : '')

  return (
    <form
      className="space-y-3"
      onSubmit={(event) => {
        event.preventDefault()
        onCreate(corporateName.trim(), organizationEmail.trim())
      }}
    >
      <div className="space-y-1">
        <Label htmlFor="attach-corporate-name">{t('fields.corporateName')}</Label>
        <Input
          id="attach-corporate-name"
          value={corporateName}
          onChange={(event) => setCorporateName(event.target.value)}
          required
        />
      </div>
      <div className="space-y-1">
        <Label htmlFor="attach-email">{t('fields.email')}</Label>
        <Input
          id="attach-email"
          type="text"
          inputMode="email"
          value={organizationEmail}
          onChange={(event) => setOrganizationEmail(event.target.value)}
          required
        />
      </div>
      <DialogFooter>
        <Button type="button" variant="outline" onClick={onCancel}>
          {t('common.cancel')}
        </Button>
        <Button type="submit" disabled={pending}>
          {t('common.save')}
        </Button>
      </DialogFooter>
    </form>
  )
}
