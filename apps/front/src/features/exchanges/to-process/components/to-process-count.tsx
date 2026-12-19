import { useQuery } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { cn } from '@/shared/lib/utils'
import { Badge } from '@/shared/ui/badge'
import { useLeftToProcess } from '../leaving'
import { exchangesToProcessQuery } from '../queries'

/** How many things are left to process, beside the « Aujourd’hui » entry. It shows nothing when none is left. */
export function ToProcessCount({ className }: { className?: string }) {
  const { t } = useTranslation()
  const { data } = useQuery(exchangesToProcessQuery())
  const count = useLeftToProcess(data)

  if (count === 0) return null

  return (
    <Badge className={cn('ms-auto bg-warning px-1.5 text-foreground tabular-nums', className)}>
      <span aria-hidden>{count}</span>
      <span className="sr-only">{t('toProcess.count', { count })}</span>
    </Badge>
  )
}
