import { zodResolver } from '@hookform/resolvers/zod'
import { Ban, CircleHelp, Clock, Euro, type LucideIcon, UserRoundX } from 'lucide-react'
import { useFormState } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { Choice, Choices } from '@/shared/forms/choices'
import { FormField } from '@/shared/forms/form-field'
import { useGuardedForm } from '@/shared/forms/guarded-form'
import { Button } from '@/shared/ui/button'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/shared/ui/dialog'
import { Textarea } from '@/shared/ui/textarea'
import { LOSS_REASONS, type LossReason, type LossValues, lossSchema } from '../schema'

const ICONS: Record<LossReason, LucideIcon> = {
  price: Euro,
  timing: Clock,
  anotherCandidateChosen: UserRoundX,
  projectAbandoned: Ban,
  other: CircleHelp,
}

type Props = {
  /** The opportunity being lost, or none while the dialog is closed. */
  name: string | null
  onLose: (values: LossValues) => void
  onCancel: () => void
}

/** Asks why an opportunity is lost: one of the known reasons, and an optional comment. */
export function LossDialog({ name, onLose, onCancel }: Props) {
  const { t } = useTranslation()

  return (
    <Dialog open={name !== null} onOpenChange={(open) => !open && onCancel()}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{t('pipeline.loss.title')}</DialogTitle>
          <DialogDescription>{name}</DialogDescription>
        </DialogHeader>
        <LossForm onLose={onLose} onCancel={onCancel} />
      </DialogContent>
    </Dialog>
  )
}

function LossForm({ onLose, onCancel }: Omit<Props, 'name'>) {
  const { t } = useTranslation()
  const form = useGuardedForm<LossValues>({
    resolver: zodResolver(lossSchema),
    defaultValues: { comment: '' },
  })
  const { errors } = useFormState({ control: form.control, name: 'reason' })

  return (
    <form onSubmit={form.handleSubmit(onLose)} noValidate className="space-y-4">
      <Choices legend={t('pipeline.loss.reason')} error={errors.reason?.message}>
        {LOSS_REASONS.map((reason) => (
          <Choice
            key={reason}
            icon={ICONS[reason]}
            label={t(`pipeline.loss.reasons.${reason}`)}
            value={reason}
            {...form.register('reason')}
          />
        ))}
      </Choices>
      <FormField
        form={form}
        name="comment"
        label={t('pipeline.loss.comment')}
        optional={t('common.optional')}
      >
        <Textarea rows={3} {...form.register('comment')} />
      </FormField>
      <DialogFooter>
        <Button type="button" variant="outline" onClick={onCancel}>
          {t('common.cancel')}
        </Button>
        <Button type="submit" variant="destructive">
          {t('pipeline.loss.confirm')}
        </Button>
      </DialogFooter>
    </form>
  )
}
