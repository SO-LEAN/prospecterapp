import { useTranslation } from 'react-i18next'
import { Button } from '@/shared/ui/button'
import {
  Dialog,
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/shared/ui/dialog'
import { useStopProspecting } from '../mutations'
import type { Organization } from '../queries'

type Props = {
  organization: Organization
  open: boolean
  onOpenChange: (open: boolean) => void
  onStopped: () => void
}

/** Stopping prospecting erases the contacts that no other organization names, so the member confirms it first. */
export function StopProspecting({ organization, open, onOpenChange, onStopped }: Props) {
  const { t } = useTranslation()
  const stop = useStopProspecting(organization.id)

  const confirm = async () => {
    await stop.mutateAsync({ link: organization._links.stopProspecting })
    onOpenChange(false)
    onStopped()
  }

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{t('organizations.stop.title', { name: organization.name })}</DialogTitle>
          <DialogDescription>{t('organizations.stop.description')}</DialogDescription>
        </DialogHeader>
        <DialogFooter>
          <DialogClose asChild>
            <Button variant="ghost">{t('common.cancel')}</Button>
          </DialogClose>
          <Button variant="destructive" disabled={stop.isPending} onClick={() => void confirm()}>
            {t('organizations.stop.confirm')}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  )
}
