import { Eye, EyeOff } from 'lucide-react'
import type * as React from 'react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from './button'
import { Input } from './input'

type Props = Omit<React.ComponentProps<'input'>, 'type' | 'className'> & {
  /** The field's label, which names the button that shows or hides it. */
  label: string
}

/**
 * A password field whose button shows what was typed, so the member reads it back, then hides it again. The button
 * sits over the field's right end, centred, so its larger target on a phone overflows the field evenly.
 */
export function PasswordInput({ label, ...props }: Props) {
  const { t } = useTranslation()
  const [shown, setShown] = useState(false)

  return (
    <div className="relative">
      <Input type={shown ? 'text' : 'password'} className="pr-10" {...props} />
      <Button
        type="button"
        variant="ghost"
        size="icon-sm"
        className="absolute top-1/2 right-0.5 -translate-y-1/2"
        aria-label={t(shown ? 'common.concealPassword' : 'common.revealPassword', { field: label })}
        onClick={() => setShown(!shown)}
      >
        {shown ? <EyeOff /> : <Eye />}
      </Button>
    </div>
  )
}
