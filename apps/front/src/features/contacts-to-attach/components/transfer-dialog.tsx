import { useTranslation } from 'react-i18next'
import type { Link } from '@/shared/api/commands'
import { memberName } from '@/shared/lib/member-name'
import { Button } from '@/shared/ui/button'
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/shared/ui/dialog'
import { useTransfer } from '../mutations'
import type { ToAttach } from '../queries'

type Props = {
  name: string
  transfer: Link
  colleagues: ToAttach['colleagues']
  open: boolean
  onClose: () => void
}

/** Transfers a contact to attach to one of the colleagues the API accepts (ADR 0146). */
export function TransferDialog({ name, transfer, colleagues, open, onClose }: Props) {
  const { t } = useTranslation()
  const transferring = useTransfer(onClose)

  return (
    <Dialog open={open} onOpenChange={(opened) => !opened && onClose()}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{t('toAttach.transferTitle', { name })}</DialogTitle>
          {colleagues.length === 0 && <DialogDescription>{t('toAttach.noColleague')}</DialogDescription>}
        </DialogHeader>
        <ul className="space-y-1">
          {colleagues.map((colleague) => (
            <li key={colleague.id}>
              <Button
                variant="ghost"
                className="w-full justify-start"
                disabled={transferring.isPending}
                onClick={() => transferring.mutate({ transfer, colleagueId: colleague.id })}
              >
                {t('toAttach.transferTo', { name: memberName(colleague) })}
              </Button>
            </li>
          ))}
        </ul>
      </DialogContent>
    </Dialog>
  )
}
