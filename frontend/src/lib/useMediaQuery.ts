import { useSyncExternalStore } from 'react'

function sAbonner(query: string, rappel: () => void) {
  if (typeof window.matchMedia !== 'function') return () => {}
  const media = window.matchMedia(query)
  media.addEventListener('change', rappel)
  return () => media.removeEventListener('change', rappel)
}

export function useMediaQuery(query: string): boolean {
  return useSyncExternalStore(
    (rappel) => sAbonner(query, rappel),
    () => (typeof window.matchMedia === 'function' ? window.matchMedia(query).matches : false),
    () => false,
  )
}

export function useEstDesktop(): boolean {
  return useMediaQuery('(min-width: 1024px)')
}
