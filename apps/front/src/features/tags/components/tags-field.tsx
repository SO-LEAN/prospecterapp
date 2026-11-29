import { TagsLine } from './tags-line'

type Props = { value: string[]; onChange: (tags: string[]) => void }

/** The tags chosen in a creation form. They are put once the holder is created. */
export function TagsField({ value, onChange }: Props) {
  return (
    <TagsLine
      tags={value.map((name) => ({
        name,
        takeOff: () => onChange(value.filter((chosen) => chosen !== name)),
      }))}
      onTag={(typed) => onChange(value.includes(typed) ? value : [...value, typed])}
    />
  )
}
