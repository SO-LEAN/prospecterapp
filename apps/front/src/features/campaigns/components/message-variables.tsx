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

/**
 * The message as the member types it. Each known variable becomes a pill with its French label, and an unknown name
 * between braces is underlined. Shown once the message holds a name between braces.
 */
export function MessageWithVariables({ message, variables }: { message: string; variables: string[] }) {
  const { t } = useTranslation()
  const pieces = piecesOf(message)

  if (pieces.every((piece) => typeof piece === 'string')) {
    return null
  }

  return (
    <figure
      aria-label={t('campaigns.variables.inMessage')}
      className="whitespace-pre-wrap rounded-md border bg-muted/40 p-3 text-sm"
    >
      {pieces.map((piece, index) => (
        // biome-ignore lint/suspicious/noArrayIndexKey: the pieces only change with the message, as a whole
        <MessagePiece key={index} piece={piece} variables={variables} />
      ))}
    </figure>
  )
}

type Piece = string | { variable: string }

function MessagePiece({ piece, variables }: { piece: Piece; variables: string[] }) {
  const { t } = useTranslation()
  const labelOf = useVariableLabels()

  if (typeof piece === 'string') {
    return <span>{piece}</span>
  }
  if (!variables.includes(piece.variable)) {
    return (
      <u title={t('campaigns.variables.unknown')} className="decoration-destructive decoration-wavy">
        {placeholderOf(piece.variable)}
      </u>
    )
  }
  return (
    <Badge variant="secondary" title={placeholderOf(piece.variable)}>
      {labelOf(piece.variable)}
    </Badge>
  )
}

const BETWEEN_BRACES = /\{([^{}]*)\}/g

/** The message cut into its text and the names it holds between braces. */
function piecesOf(message: string): Piece[] {
  const pieces: Piece[] = []
  let end = 0
  for (const match of message.matchAll(BETWEEN_BRACES)) {
    pieces.push(message.slice(end, match.index), { variable: match[1] ?? '' })
    end = match.index + match[0].length
  }
  pieces.push(message.slice(end))
  return pieces.filter((piece) => piece !== '')
}

/** A variable's French label. A variable the front does not translate yet shows its name. */
function useVariableLabels() {
  const { t } = useTranslation()

  return (variable: string) => t(`campaigns.variables.names.${variable}`, variable)
}

const placeholderOf = (variable: string) => `{${variable}}`
