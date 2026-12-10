import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { fullNameOf } from '@/features/contacts/queries'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/shared/ui/card'
import { campaignMessageQuery } from '../queries'
import type { LiveTarget } from '../use-live-target'
import { ToAttachLeftOut, ToAttachReason, waitsToBeAttached } from './to-attach'

type Props = {
  target: LiveTarget
  /** The campaign once prepared. The preview renders its saved message. Undefined before it is prepared. */
  campaignId?: string
  /** The typed message differs from the saved one. The preview renders only the saved message. */
  changed: boolean
}

/**
 * The contacts that the campaign targets as it is typed, with their current tags. The API renders the saved
 * draft's message for the contact that is hovered or focused.
 */
export function CampaignTarget({ target, campaignId, changed }: Props) {
  const { contacts, found, toAttach, noTarget, loadMore } = target
  const { t } = useTranslation()
  const [previewed, setPreviewed] = useState<string | null>(
    contacts.find((contact) => !waitsToBeAttached(contact))?.id ?? null,
  )

  return (
    <div className="space-y-4">
      <Card>
        <CardHeader>
          <CardTitle>{t('campaigns.target.title')}</CardTitle>
          {noTarget === null && (
            <>
              <p className="text-muted-foreground text-sm">{t('campaigns.target.count', { count: found })}</p>
              <ToAttachLeftOut count={toAttach} />
            </>
          )}
        </CardHeader>
        <CardContent>
          {noTarget !== null ? (
            <p className="text-muted-foreground text-sm">{t(`campaigns.target.${noTarget}`)}</p>
          ) : contacts.length === 0 ? (
            <p className="text-muted-foreground text-sm">{t('campaigns.target.none')}</p>
          ) : (
            <ul className="divide-y">
              {contacts.map((contact) =>
                waitsToBeAttached(contact) ? (
                  <li key={contact.id} aria-disabled className="flex flex-col px-2 py-2 text-sm opacity-60">
                    <span className="font-medium">{fullNameOf(contact)}</span>
                    <ToAttachReason />
                  </li>
                ) : (
                  <li key={contact.id}>
                    <button
                      type="button"
                      aria-pressed={previewed === contact.id}
                      onMouseEnter={() => setPreviewed(contact.id)}
                      onFocus={() => setPreviewed(contact.id)}
                      className={cn(
                        'flex w-full flex-col items-start rounded-md px-2 py-2 text-left text-sm hover:bg-muted',
                        previewed === contact.id && 'bg-muted',
                      )}
                    >
                      <span className="font-medium">{fullNameOf(contact)}</span>
                      <span className="text-muted-foreground text-xs">
                        {contact.organizations.map((organization) => organization.name).join(', ')}
                      </span>
                    </button>
                  </li>
                ),
              )}
            </ul>
          )}
          {loadMore && (
            <Button variant="outline" className="mt-3 w-full" onClick={loadMore}>
              {t('common.loadMore')}
            </Button>
          )}
        </CardContent>
      </Card>
      {campaignId && previewed && (
        <MessagePreview campaignId={campaignId} contactId={previewed} changed={changed} />
      )}
    </div>
  )
}

/** The saved campaign message, which the API renders for one contact. */
export function MessagePreview({
  campaignId,
  contactId,
  changed,
}: {
  campaignId: string
  contactId: string
  changed: boolean
}) {
  const { t } = useTranslation()
  const message = useQuery(campaignMessageQuery(campaignId, contactId))

  return (
    <Card>
      <CardHeader>
        <CardTitle>{t('campaigns.preview.title')}</CardTitle>
        <p className="text-muted-foreground text-sm">
          {changed ? t('campaigns.preview.ofTheSaved') : t('campaigns.preview.hint')}
        </p>
      </CardHeader>
      <CardContent aria-live="polite" className="space-y-2 text-sm">
        {message.data?.subject && (
          <p className="font-medium">{t('campaigns.preview.subject', { subject: message.data.subject })}</p>
        )}
        <p className="whitespace-pre-wrap">{message.data?.text}</p>
      </CardContent>
    </Card>
  )
}
