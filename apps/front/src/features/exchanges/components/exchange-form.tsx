import { zodResolver } from '@hookform/resolvers/zod'
import { ArrowDownLeft, ArrowUpRight, Paperclip, X } from 'lucide-react'
import { useState } from 'react'
import { type DefaultValues, useForm, useFormState, useWatch } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { applyViolations } from '@/shared/api/problem'
import { Choice, Choices } from '@/shared/forms/choices'
import { FormField } from '@/shared/forms/form-field'
import { formatSize } from '@/shared/lib/format'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { Button } from '@/shared/ui/button'
import { CHANNEL_ICONS } from '@/shared/ui/event/channel'
import { FileDropZone } from '@/shared/ui/file-drop-zone'
import { Input } from '@/shared/ui/input'
import { Textarea } from '@/shared/ui/textarea'
import { CHANNELS, DIRECTIONS, directionWordsOf, type ExchangeFacts, isAgreedUpon } from '../queries'
import {
  type ExchangeValues,
  exchangeFields,
  exchangeSchema,
  localMoment,
  newExchange,
  toExchangeFacts,
} from '../schema'
import { MadeConformField } from './made-conform-field'

type Props = {
  onSubmit: (facts: ExchangeFacts) => Promise<unknown>
  onCancel: () => void
  /** The exchange to correct. By default, a new exchange is received, now. */
  defaultValues?: DefaultValues<ExchangeValues>
  /** Once its contact is forgotten, the correction may declare the exchange redacted. */
  mayDeclareConform?: boolean
}

const DIRECTION_ICONS = { inbound: ArrowDownLeft, outbound: ArrowUpRight }

/** A file chosen to attach. The same file may be chosen twice. */
export type ChosenFile = { key: string; file: File }

/**
 * Corrects a logged exchange: its channel, its direction, whether it was missed, its moment and its text. Its files are
 * in its detail. A new exchange is logged in one sentence (`NoteForm`).
 */
export function ExchangeForm({ onSubmit, onCancel, defaultValues, mayDeclareConform = false }: Props) {
  const { t } = useTranslation()
  const [globalErrors, setGlobalErrors] = useState<string[]>([])
  const form = useForm<ExchangeValues>({
    resolver: zodResolver(exchangeSchema),
    defaultValues: defaultValues ?? newExchange(new Date()),
  })
  const { errors, isSubmitting } = useFormState({ control: form.control })
  const channel = useWatch({ control: form.control, name: 'channel' })

  const submit = form.handleSubmit(async (values) => {
    setGlobalErrors([])
    try {
      await onSubmit(toExchangeFacts(values))
    } catch (error) {
      setGlobalErrors(applyViolations(error, form.setError, exchangeFields))
    }
  })

  return (
    <form onSubmit={submit} noValidate className="space-y-4">
      {globalErrors.length > 0 && (
        <Alert variant="destructive">
          <AlertDescription>{globalErrors.join(' ')}</AlertDescription>
        </Alert>
      )}

      <Choices legend={t('exchanges.channel')} error={errors.channel?.message}>
        {CHANNELS.map((value) => (
          <Choice
            key={value}
            icon={CHANNEL_ICONS[value]}
            label={t(`exchanges.channels.${value}`)}
            value={value}
            {...form.register('channel')}
          />
        ))}
      </Choices>

      <Choices legend={t('exchanges.direction')}>
        {DIRECTIONS.map((value) => (
          <Choice
            key={value}
            icon={DIRECTION_ICONS[value]}
            label={t(`exchanges.directions.${directionWordsOf(channel)}.${value}`)}
            value={value}
            {...form.register('direction')}
          />
        ))}
      </Choices>

      {isAgreedUpon(channel) && (
        <label className="flex items-center gap-2 text-sm">
          <input type="checkbox" className="size-4 accent-primary" {...form.register('missed')} />
          {t('exchanges.missedLabel')}
        </label>
      )}

      <FormField form={form} name="occurredAt" label={t('exchanges.occurredAt')}>
        <Input type="datetime-local" max={localMoment(new Date())} {...form.register('occurredAt')} />
      </FormField>
      <FormField
        form={form}
        name="text"
        label={t('exchanges.text')}
        optional={t('common.optional')}
        hint={t('exchanges.textHint')}
      >
        <Textarea rows={3} {...form.register('text')} />
      </FormField>
      {mayDeclareConform && <MadeConformField {...form.register('redacted')} />}

      <div className="flex justify-end gap-2">
        <Button type="button" variant="ghost" onClick={onCancel}>
          {t('common.cancel')}
        </Button>
        <Button type="submit" disabled={isSubmitting}>
          {isSubmitting ? t('common.saving') : t('common.save')}
        </Button>
      </div>
    </form>
  )
}

/** The files chosen to attach to an exchange. One click removes one. The member drops or chooses more. */
export function FilesField({
  files,
  onChange,
}: {
  files: ChosenFile[]
  onChange: (files: ChosenFile[]) => void
}) {
  const { t } = useTranslation()

  return (
    <fieldset className="space-y-2">
      <legend className="font-medium text-sm">{t('exchanges.attachments.title')}</legend>
      {files.length > 0 && (
        <ul className="space-y-1 text-sm">
          {files.map(({ key, file }) => (
            <li key={key} className="flex items-center gap-2">
              <Paperclip aria-hidden className="size-4 shrink-0 text-muted-foreground" />
              <span className="min-w-0 flex-1 truncate">{file.name}</span>
              <span className="shrink-0 text-muted-foreground text-xs">{formatSize(file.size)}</span>
              <Button
                type="button"
                variant="ghost"
                size="icon"
                aria-label={t('exchanges.attachments.remove', { name: file.name })}
                onClick={() => onChange(files.filter((chosen) => chosen.key !== key))}
              >
                <X aria-hidden />
              </Button>
            </li>
          ))}
        </ul>
      )}
      <FileDropZone
        invitation={t('exchanges.attachments.drop')}
        choose={t('exchanges.attachments.choose')}
        hint={t('exchanges.attachments.heaviest')}
        onFiles={(added) =>
          onChange([...files, ...added.map((file) => ({ key: crypto.randomUUID(), file }))])
        }
      />
    </fieldset>
  )
}
