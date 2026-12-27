import type { ClipboardEvent } from 'react'

const WEB_SCHEMES = ['http:', 'https:']

const VIDEO_CALL_DOMAINS: Record<string, string[]> = {
  Meet: ['meet.google.com'],
  Teams: ['teams.microsoft.com', 'teams.live.com'],
  Zoom: ['zoom.us'],
}

/** It ends at a space or at a character that usually closes it in an invitation. */
const WEB_ADDRESS = /https?:\/\/[^\s<>"'()[\]]+/g

/** The core refuses any other link. */
export function isAWebAddress(link: string): boolean {
  return URL.canParse(link) && WEB_SCHEMES.includes(new URL(link).protocol)
}

export function videoCallServiceOf(link: string): string | null {
  if (!URL.canParse(link)) return null

  const host = new URL(link).hostname
  const isOn = (domain: string) => host === domain || host.endsWith(`.${domain}`)
  return Object.entries(VIDEO_CALL_DOMAINS).find(([, domains]) => domains.some(isOn))?.[0] ?? null
}

const isAVideoCall = (link: string) => videoCallServiceOf(link) !== null

export function videoCallLinkIn(invitation: string): string | null {
  return (
    (invitation.match(WEB_ADDRESS) ?? []).find((link) => isAWebAddress(link) && isAVideoCall(link)) ?? null
  )
}

export const takingTheLinkOfAnInvitation =
  (setLink: (link: string) => void) => (event: ClipboardEvent<HTMLInputElement>) => {
    const link = videoCallLinkIn(event.clipboardData.getData('text'))
    if (link) {
      event.preventDefault()
      setLink(link)
    }
  }
