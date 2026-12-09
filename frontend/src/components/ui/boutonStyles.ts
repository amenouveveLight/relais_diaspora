import { cn } from '../../lib/cn'

export type Variante = 'primaire' | 'secondaire' | 'fantome' | 'danger'

const styles: Record<Variante, string> = {
  primaire:
    'bg-relais text-white enabled:hover:bg-relais-nuit disabled:bg-gris-300 disabled:text-gris-500',
  secondaire:
    'border-[1.5px] border-relais bg-white text-relais enabled:hover:bg-relais-fond disabled:border-gris-300 disabled:text-gris-500',
  fantome: 'text-relais enabled:hover:bg-relais-fond disabled:text-gris-500',
  danger:
    'bg-erreur text-white enabled:hover:bg-[#8E1B1B] disabled:bg-gris-300 disabled:text-gris-500',
}

export function classesBouton(variante: Variante, extra?: string) {
  return cn(
    'inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-champ px-5 text-base font-semibold transition-colors disabled:cursor-not-allowed',
    styles[variante],
    extra,
  )
}