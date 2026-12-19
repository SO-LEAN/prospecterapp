import { useTranslation } from 'react-i18next'
import { FilterToggle } from '@/shared/ui/filter-toggle'
import { TEMPERATURES, type Temperature, TemperatureBadge } from '@/shared/ui/temperature-badge'

/** The temperatures the address names, separated by commas. It ignores a name that is no temperature. */
export const chosenTemperaturesIn = (temperature: string | undefined): Temperature[] =>
  TEMPERATURES.filter((each) => temperature?.split(',').includes(each))

/** The temperatures as the address and the search name them, or nothing when none is chosen. */
export const searchOfTemperatures = (temperatures: Temperature[]) =>
  temperatures.length === 0 ? undefined : temperatures.join(',')

/** Keeps only what has the temperatures chosen, one or more, or lists everything when none is. */
export function TemperatureFilter({
  chosen,
  onChange,
}: {
  chosen: Temperature[]
  onChange: (temperatures: Temperature[]) => void
}) {
  const { t } = useTranslation()
  const toggled = (temperature: Temperature) =>
    TEMPERATURES.filter((each) => (each === temperature) !== chosen.includes(each))

  return (
    <fieldset className="flex flex-wrap gap-1">
      <legend className="sr-only">{t('temperatures.title')}</legend>
      {TEMPERATURES.map((temperature) => (
        <FilterToggle
          key={temperature}
          size="sm"
          pressed={chosen.includes(temperature)}
          onPressedChange={() => onChange(toggled(temperature))}
        >
          <TemperatureBadge temperature={temperature} />
        </FilterToggle>
      ))}
    </fieldset>
  )
}
