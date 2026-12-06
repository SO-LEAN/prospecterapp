import { useQueryClient } from '@tanstack/react-query'
import { api } from '@/shared/api/client'
import { useCommand } from '@/shared/api/commands'
import type { components } from '@/shared/api/schema'
import { myBookingPageQuery } from './queries'

export type BookingPage = components['schemas']['BookingPageResource']
export type Window = components['schemas']['WindowResource']

/** Every action answers with my page as it now is. The answer replaces the cached page, refreshed on my clock. */
function useKeepMyPage() {
  const queryClient = useQueryClient()

  return (page: BookingPage) => {
    queryClient.setQueryData(myBookingPageQuery().queryKey, page)
    void queryClient.invalidateQueries({ queryKey: myBookingPageQuery().queryKey })
  }
}

export function useSetWindows() {
  return useCommand('setWindows', { onSuccess: useKeepMyPage() })
}

export function useAddInactivePeriod() {
  return useCommand('addInactivePeriod', { onSuccess: useKeepMyPage() })
}

export function useRemoveInactivePeriod() {
  return useCommand('removeInactivePeriod', { onSuccess: useKeepMyPage() })
}

export function useOfferChannels() {
  return useCommand('offerChannels', { onSuccess: useKeepMyPage() })
}

export function useChooseSlotDuration() {
  return useCommand('chooseSlotDuration', { onSuccess: useKeepMyPage() })
}

export function useOpenBooking() {
  return useCommand('openBooking', { onSuccess: useKeepMyPage() })
}

export function useCloseBooking() {
  return useCommand('closeBooking', { onSuccess: useKeepMyPage() })
}

/** Books a slot through its public link. The booker's form shows the refusals. */
export function useBookSlot() {
  return api.useMutation('post', '/api/booking-pages/{code}/appointments', {
    meta: { silentValidation: true },
  })
}

export function useChangeBookingLink() {
  return useCommand('changeBookingLink', { onSuccess: useKeepMyPage() })
}
