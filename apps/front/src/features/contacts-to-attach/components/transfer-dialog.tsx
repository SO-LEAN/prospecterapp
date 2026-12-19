import { useQuery } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { myTeamQuery, nameOfTeammate } from '@/features/team/queries'
import type { Link } from '@/shared/api/commands'
import { Button } from '@/shared/ui/button'
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/shared/ui/dialog'
import { useTransfer } from '../mutations'

type Props = {
  name: string
  transfer: Link
  open: boolean
  onClose: () => void
}

/** Transfers a contact to attach to one of my colleagues. I am not one of them (ADR 0146). */
export function TransferDialog({ name, transfer, open, onClose }: Props) {
  const { t } = useTranslation()
  const transferring = useTransfer(onClose)
  const team = useQuery({ ...myTeamQuery(), enabled: open })
  const colleagues = (team.data?.members ?? []).filter((member) => !member.me)

  return (
    <Dialog open={open} onOpenChange={(opened) => !opened && onClose()}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{t('toAttach.transferTitle', { name })}</DialogTitle>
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
                {t('toAttach.transferTo', { name: nameOfTeammate(colleague) || (colleague.email ?? '') })}
              </Button>
            </li>
          ))}
        </ul>
      </DialogContent>
    </Dialog>
  )
}
