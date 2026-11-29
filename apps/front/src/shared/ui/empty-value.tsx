import { useTranslation } from 'react-i18next'
import { useStartEditing } from './editable-section'

/**
 * What a section shows for a value nobody gave. When the section offers to edit it, an invitation opens its editor
 * with the cursor in `field`, the field it names. Otherwise it shows a discreet dash.
 */
export function EmptyValue({ invitation, field }: { invitation?: string; field?: string }) {
  const { t } = useTranslation()
  const startEditing = useStartEditing()

  if (invitation && startEditing) {
    return (
      <button
        type="button"
        onClick={() => startEditing(field)}
        className="text-primary underline-offset-4 hover:underline"
      >
        {invitation}
      </button>
    )
  }
  return (
    <span className="text-muted-foreground">
      <span aria-hidden>—</span>
      <span className="sr-only">{t('common.notProvided')}</span>
    </span>
  )
}
