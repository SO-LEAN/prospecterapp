import { useLocation } from '@tanstack/react-router'
import { useEffect } from 'react'

/** The router scrolls to the anchor when the page renders, before a section shown later is there. */
export function LandOnTheLinkedSection() {
  const anchor = useLocation({ select: (location) => location.hash })

  useEffect(() => {
    document.getElementById(anchor)?.scrollIntoView()
  }, [anchor])

  return null
}
