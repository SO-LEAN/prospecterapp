import { MessageSquareText } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { useOpenTheExchange } from '@/features/exchanges/components/opened-exchange'
import type { components } from '@/shared/api/schema'
import { Button } from '@/shared/ui/button'

type Link = components['schemas']['LinkResource']

export function OpenTheExchange({ exchange, name }: { exchange: Link | undefined; name: string }) {
  const { t } = useTranslation()
  const open = useOpenTheExchange()

  if (!exchange) {
    return null
  }

  return (
    <Button
      variant="ghost"
      size="icon"
      aria-label={t('campaigns.recipients.openExchange', { name })}
      onClick={() => open(exchangeIdOf(exchange))}
    >
      <MessageSquareText aria-hidden />
    </Button>
  )
}

function exchangeIdOf({ href }: Link): string {
  return href.split('/').pop() ?? ''
}
