import { ChevronDown, type LucideIcon } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/shared/ui/button'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuRadioGroup,
  DropdownMenuRadioItem,
  DropdownMenuTrigger,
} from '@/shared/ui/dropdown-menu'

/** One of the values a token offers. */
export type TokenOption<Value extends string> = { value: Value; label: string; icon?: LucideIcon }

type Props<Value extends string> = {
  /** What the token chooses, which screen readers say before its value: « Canal : Appel ». */
  name: string
  value: Value
  options: TokenOption<Value>[]
  onChange: (value: Value) => void
}

/** A word of a sentence that the member changes: it shows the chosen value, and opens the others in a menu. */
export function SentenceToken<Value extends string>({ name, value, options, onChange }: Props<Value>) {
  const { t } = useTranslation()
  const chosen = options.find((option) => option.value === value)
  const Icon = chosen?.icon
  const label = chosen?.label ?? ''

  return (
    <DropdownMenu>
      <DropdownMenuTrigger asChild>
        <Button
          type="button"
          variant="secondary"
          size="sm"
          aria-label={t('common.token', { name, value: label })}
        >
          {Icon && <Icon aria-hidden />}
          {label}
          <ChevronDown aria-hidden className="opacity-60" />
        </Button>
      </DropdownMenuTrigger>
      <DropdownMenuContent align="start">
        <DropdownMenuRadioGroup
          value={value}
          onValueChange={(picked) => {
            const option = options.find((offered) => offered.value === picked)
            if (option) onChange(option.value)
          }}
        >
          {options.map(({ value: offered, label, icon: OptionIcon }) => (
            <DropdownMenuRadioItem key={offered} value={offered}>
              {OptionIcon && <OptionIcon aria-hidden />}
              {label}
            </DropdownMenuRadioItem>
          ))}
        </DropdownMenuRadioGroup>
      </DropdownMenuContent>
    </DropdownMenu>
  )
}
