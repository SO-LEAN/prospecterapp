import { createFileRoute, redirect } from '@tanstack/react-router'

/** My account's former page. Its cards are now in the settings, my profile first. */
export const Route = createFileRoute('/_app/account')({
  beforeLoad: () => {
    throw redirect({ to: '/settings/profile', replace: true })
  },
})
