import { Ellipsis, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/shared/ui/button'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/shared/ui/dropdown-menu'
import type { Contact } from '../queries'
import { ForgetContact } from './forget-contact'

type Props = { contact: Contact; onForgotten: () => void }

/**
 * The « … » menu in the contact card's header. It holds the secondary gestures, currently « Oublier ce contact ». It
 * shows only while the card offers one of them.
 */
export function ContactMenu({ contact, onForgotten }: Props) {
  const { t } = useTranslation()
  const [forgetting, setForgetting] = useState(false)

  if (!contact._links.forget) return null
  return (
    <>
      <DropdownMenu>
        <DropdownMenuTrigger asChild>
          <Button variant="outline" size="icon" aria-label={t('contacts.menu')}>
            <Ellipsis aria-hidden />
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end">
          <DropdownMenuItem variant="destructive" onSelect={() => setForgetting(true)}>
            <Trash2 aria-hidden /> {t('contacts.forget.action')}
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>
      <ForgetContact
        contact={contact}
        open={forgetting}
        onOpenChange={setForgetting}
        onForgotten={onForgotten}
      />
    </>
  )
}
