import { useCanGoBack, useRouter } from '@tanstack/react-router'

/** So that leaving a form does not stack its opening page again. Without history, it goes to `fallback`. */
export function useGoBack(fallback: () => unknown) {
  const router = useRouter()
  const canGoBack = useCanGoBack()

  return () => {
    if (canGoBack) {
      router.history.back()
    } else {
      void fallback()
    }
  }
}
