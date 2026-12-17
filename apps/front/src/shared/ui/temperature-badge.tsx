import { useTranslation } from 'react-i18next'
import type { components } from '@/shared/api/schema'
import { cn } from '@/shared/lib/utils'

/** How warm the relation is, as the API reads it on the member's clock. */
export type Temperature = components['schemas']['OrganizationResource']['temperature']

/** The temperatures, from the warmest to the coldest. */
export const TEMPERATURES = ['hot', 'warm', 'mild', 'cool', 'cold', 'none'] as const satisfies Temperature[]

const DOTS: Record<Temperature, string> = {
  hot: 'bg-temperature-hot',
  warm: 'bg-temperature-warm',
  mild: 'bg-temperature-mild',
  cool: 'bg-temperature-cool',
  cold: 'bg-temperature-cold',
  none: 'bg-temperature-none',
}

/** A temperature's dot and its label: the colour never speaks alone. */
export function TemperatureBadge({
  temperature,
  className,
}: {
  temperature: Temperature
  className?: string
}) {
  const { t } = useTranslation()

  return (
    <span className={cn('inline-flex items-center gap-1.5 whitespace-nowrap', className)}>
      <span aria-hidden className={cn('size-2.5 shrink-0 rounded-full', DOTS[temperature])} />
      {t(`temperatures.${temperature}`)}
    </span>
  )
}

/** A temperature's dot alone, beside a name: a screen reader and a hover still name it. */
export function TemperatureDot({ temperature, className }: { temperature: Temperature; className?: string }) {
  const { t } = useTranslation()
  const label = t(`temperatures.${temperature}`)

  return (
    <span
      role="img"
      aria-label={label}
      title={label}
      className={cn('inline-block size-2.5 shrink-0 rounded-full', DOTS[temperature], className)}
    />
  )
}
