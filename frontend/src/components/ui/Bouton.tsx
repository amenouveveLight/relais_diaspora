import type { ButtonHTMLAttributes } from 'react'
import { cn } from '../../lib/cn'

type Variante = 'primaire' | 'secondaire' | 'fantome' | 'danger'

const styles: Record<Variante, string> = {
  primaire:
    'bg-relais text-white enabled:hover:bg-relais-nuit disabled:bg-gris-300 disabled:text-gris-500',
  secondaire:
    'border-[1.5px] border-relais bg-white text-relais enabled:hover:bg-relais-fond disabled:border-gris-300 disabled:text-gris-500',
  fantome:
    'text-relais enabled:hover:bg-relais-fond disabled:text-gris-500',
  danger:
    'bg-erreur text-white enabled:hover:bg-[#8E1B1B] disabled:bg-gris-300 disabled:text-gris-500',
}

type Props = ButtonHTMLAttributes<HTMLButtonElement> & {
  variante?: Variante
  chargement?: boolean
}

export default function Bouton({
  variante = 'primaire',
  chargement = false,
  disabled,
  className,
  children,
  type = 'button',
  ...reste
}: Props) {
  return (
    <button
      type={type}
      disabled={disabled || chargement}
      aria-busy={chargement || undefined}
      className={cn(
        'inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-champ px-5 text-base font-semibold transition-colors disabled:cursor-not-allowed',
        styles[variante],
        className,
      )}
      {...reste}
    >
      {chargement && (
        <span
          aria-hidden="true"
          className="size-4 animate-spin rounded-full border-2 border-current border-r-transparent motion-reduce:animate-none"
        />
      )}
      {chargement ? 'Patientez…' : children}
    </button>
  )
}