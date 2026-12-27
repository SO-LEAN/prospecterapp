import { TagsLine } from './tags-line'

type Props = { value: string[]; onChange: (tags: string[]) => void }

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
