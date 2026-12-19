import { Loader2, MailSearch } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/shared/ui/button'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuTrigger,
} from '@/shared/ui/dropdown-menu'
import { CATCH_UP_PERIODS, type CatchUpCorrespondent, useCatchUpGmail } from '../mutations'

/**
 * Catches up the e-mails that my Gmail mailbox exchanged with a contact, or with an organization itself. I choose how
 * far back: the last 12, 24 or 36 months, or the whole mailbox. It takes the 200 newest ones of that period, and the
 * menu says so. They arrive in the timeline as the import logs them. The button shows when the contact or the
 * organization's timeline gives its link, and follows it.
 */
export function CatchUpGmail(correspondent: CatchUpCorrespondent) {
  const { t } = useTranslation()
  const catchUp = useCatchUpGmail()

  return (
    <DropdownMenu>
      <DropdownMenuTrigger asChild>
        <Button size="sm" variant="outline" disabled={catchUp.isPending}>
          {catchUp.isPending ? <Loader2 aria-hidden className="animate-spin" /> : <MailSearch aria-hidden />}
          {t(catchUp.isPending ? 'exchanges.catchUpGmail.reading' : 'exchanges.catchUpGmail.action')}
        </Button>
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end">
        <DropdownMenuLabel>{t('exchanges.catchUpGmail.newest')}</DropdownMenuLabel>
        {CATCH_UP_PERIODS.map((period) => (
          <DropdownMenuItem key={period} onSelect={() => catchUp.mutate({ correspondent, period })}>
            {t(`exchanges.catchUpGmail.period.${period}`)}
          </DropdownMenuItem>
        ))}
      </DropdownMenuContent>
    </DropdownMenu>
  )
}
