import { createFileRoute, redirect } from '@tanstack/react-router'

/** The mode opens on the sign-ups to validate, its only section today. */
export const Route = createFileRoute('/super-admin/')({
  beforeLoad: () => {
    throw redirect({ to: '/super-admin/sign-ups', replace: true })
  },
})
