const QUOTE = '"'

/** The lines of a CSV text, each split into its fields. A quoted field keeps the separators it holds. */
export function readCsv(text: string): string[][] {
  const unixText = text.replaceAll('\r\n', '\n')
  const separator = separatorOf(unixText.split('\n')[0] ?? '')
  const lines: string[][] = []
  let fields: string[] = []
  let field = ''
  let quoted = false
  let previous = ''

  for (const character of unixText) {
    if (character === QUOTE) {
      field += isAQuoteDoubled(quoted, previous) ? QUOTE : ''
      quoted = !quoted
    } else if (quoted) {
      field += character
    } else if (character === separator) {
      fields.push(field)
      field = ''
    } else if (character === '\n') {
      lines.push([...fields, field])
      fields = []
      field = ''
    } else {
      field += character
    }
    previous = character
  }
  lines.push([...fields, field])

  return lines.filter((line) => !isBlank(line))
}

const isBlank = (line: string[]) => line.length === 1 && line[0] === ''

/** A quote that opens a field right after the quote that closed it is a quote the field holds, written twice. */
const isAQuoteDoubled = (quoted: boolean, previous: string) => !quoted && previous === QUOTE

/** A French spreadsheet separates its fields with semicolons, since its decimal separator is the comma. */
function separatorOf(header: string): string {
  return countOf(';', header) > countOf(',', header) ? ';' : ','
}

const countOf = (character: string, line: string) => line.split(character).length - 1
