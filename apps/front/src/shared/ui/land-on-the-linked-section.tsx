import { useLocation } from '@tanstack/react-router'
import { useEffect } from 'react'

/**
 * Scrolls the section the URL's anchor names into view once it shows. The router scrolls to the anchor when the page
 * renders. A section shown later, such as the rail held back until its feed is read, is not there yet.
 */
export function LandOnTheLinkedSection() {
  const anchor = useLocation({ select: (location) => location.hash })

  useEffect(() => {
    document.getElementById(anchor)?.scrollIntoView()
  }, [anchor])

  return null
}
