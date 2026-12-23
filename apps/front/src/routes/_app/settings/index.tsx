import { createFileRoute, redirect } from '@tanstack/react-router'
import { zodValidator } from '@tanstack/zod-adapter'
import { z } from 'zod'

/** The sections that the configuration named in its search parameter, before each one had its own address. */
const formerSearchSchema = z.object({
  section: z.enum(['reminders', 'booking', 'connectors']).optional().catch(undefined),
})

export const Route = createFileRoute('/_app/settings/')({
  validateSearch: zodValidator(formerSearchSchema),
  beforeLoad: ({ search: { section } }) => {
    throw redirect({ to: `/settings/${section ?? 'profile'}` })
  },
})
