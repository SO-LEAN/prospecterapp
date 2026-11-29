import { useTranslation } from 'react-i18next'
import { Badge } from '@/shared/ui/badge'

/** The variables a campaign's message can hold, as the api names them: each a pill beside how to write it. */
export function OfferedVariables({ variables }: { variables: string[] }) {
  const { t } = useTranslation()
  const labelOf = useVariableLabels()

  return (
    <ul aria-label={t('campaigns.variables.offered')} className="flex flex-wrap gap-x-3 gap-y-1 text-xs">
      {variables.map((variable) => (
        <li key={variable} className="flex items-center gap-1">
          <Badge variant="secondary">{labelOf(variable)}</Badge>{' '}
          <code className="text-muted-foreground">{placeholderOf(variable)}</code>
        </li>
      ))}
    </ul>
  )
}

/** A variable's French label. A variable the front does not translate yet shows its name. */
function useVariableLabels() {
  const { t } = useTranslation()

  return (variable: string) => t(`campaigns.variables.names.${variable}`, variable)
}

const placeholderOf = (variable: string) => `{${variable}}`
