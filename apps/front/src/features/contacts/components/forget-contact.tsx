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
import { useForgetContact } from '../mutations'
import { type Contact, fullNameOf } from '../queries'

type Props = {
  contact: Contact
  open: boolean
  onOpenChange: (open: boolean) => void
  onForgotten: () => void
}

/** Erasing a person cannot be undone, so the member confirms it first. */
export function ForgetContact({ contact, open, onOpenChange, onForgotten }: Props) {
  const { t } = useTranslation()
  const forget = useForgetContact(contact.id)

  const confirm = async () => {
    await forget.mutateAsync({ link: contact._links.forget })
    onOpenChange(false)
    onForgotten()
  }

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{t('contacts.forget.title', { name: fullNameOf(contact) })}</DialogTitle>
          <DialogDescription>{t('contacts.forget.description')}</DialogDescription>
        </DialogHeader>
        <DialogFooter>
          <DialogClose asChild>
            <Button variant="ghost">{t('common.cancel')}</Button>
          </DialogClose>
          <Button variant="destructive" disabled={forget.isPending} onClick={() => void confirm()}>
            {t('contacts.forget.confirm')}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  )
}
