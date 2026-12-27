import { screen } from '@testing-library/react'

/** What the picker's helpers need of a `userEvent`, whether set up by the test or the default one. */
type AUser = {
  click: (element: Element) => Promise<unknown>
  keyboard: (text: string) => Promise<unknown>
}

/**
 * Opens the sales date picker labelled `field`, presses the shortcut whose name starts with `shortcut` (« Demain »,
 * « Aujourd’hui »), then closes the picker when its time is left to choose.
 */
export async function chooseTheShortcut(user: AUser, shortcut: string, field: string) {
  await user.click(screen.getByLabelText(field))
  await user.click(screen.getByRole('button', { name: (name) => name.startsWith(shortcut) }))
  if (screen.queryByRole('group', { name: 'Raccourcis' })) await user.keyboard('{Escape}')
}
