import { Link2, TriangleAlert, UserRoundPlus } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import type { Link } from '@/shared/api/commands'
import { formatDay } from '@/shared/lib/format'
import { Button } from '@/shared/ui/button'
import type { ToAttach } from '../queries'
import { AttachDialog } from './attach-dialog'
import { TransferDialog } from './transfer-dialog'

type Props = {
  contactId: string
  toAttach: ToAttach
  /** Their name and email, to attach them. They come with the right to manage personal data, which attaching needs. */
  attaching?: { name: string; email: string | null }
  /** Their name, and the link to transfer them, which only the member who holds them gets. */
  transferring?: { name: string; transfer: Link }
}

/** On the page of a contact who waits for me to attach them: the day they are erased if nobody does (ADR 0146). */
export function ToAttachBanner({ contactId, toAttach, attaching, transferring }: Props) {
  const { t } = useTranslation()
  const [open, setOpen] = useState(false)
  const [transferOpen, setTransferOpen] = useState(false)
  const date = formatDay(new Date(toAttach.erasableFrom))

  return (
    <div
      role="status"
      className="flex flex-wrap items-center gap-3 rounded-lg border border-warning bg-warning/15 p-3 text-sm"
    >
      <TriangleAlert aria-hidden className="size-4 shrink-0" />
      <span className="flex-1 font-medium">{t('toAttach.erasedOn', { date })}</span>
      {attaching && (
        <>
          <Button size="sm" onClick={() => setOpen(true)}>
            <Link2 aria-hidden /> {t('toAttach.attach')}
          </Button>
          <AttachDialog
            contactId={contactId}
            name={attaching.name}
            email={attaching.email}
            open={open}
            onClose={() => setOpen(false)}
          />
        </>
      )}
      {transferring && (
        <>
          <Button size="sm" variant="outline" onClick={() => setTransferOpen(true)}>
            <UserRoundPlus aria-hidden /> {t('toAttach.transfer')}
          </Button>
          <TransferDialog
            name={transferring.name}
            transfer={transferring.transfer}
            colleagues={toAttach.colleagues}
            open={transferOpen}
            onClose={() => setTransferOpen(false)}
          />
        </>
      )}
    </div>
  )
}
