import type { ButtonHTMLAttributes } from 'react'
import { classesBouton, type Variante } from './boutonStyles'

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
      className={classesBouton(variante, className)}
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