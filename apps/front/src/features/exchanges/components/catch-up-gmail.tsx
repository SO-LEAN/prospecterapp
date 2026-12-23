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
