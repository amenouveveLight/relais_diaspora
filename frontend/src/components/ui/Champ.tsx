import { useId } from 'react'
import type { InputHTMLAttributes } from 'react'
import { cn } from '../../lib/cn'

type Props = InputHTMLAttributes<HTMLInputElement> & {
  label: string
  aide?: string
  erreur?: string
}

export default function Champ({ label, aide, erreur, id, className, ...reste }: Props) {
  const auto = useId()
  const identifiant = id ?? auto
  const idAide = `${identifiant}-aide`
  const idErreur = `${identifiant}-erreur`

  return (
    <div className="flex w-full flex-col gap-1.5">
      <label htmlFor={identifiant} className="text-sm font-semibold text-gris-700">
        {label}
      </label>
      <input
        id={identifiant}
        aria-invalid={erreur ? true : undefined}
        aria-describedby={erreur ? idErreur : aide ? idAide : undefined}
        className={cn(
          'min-h-12 w-full rounded-champ bg-white px-3.5 text-base text-encre placeholder:text-gris-500 disabled:bg-gris-200 disabled:text-gris-500',
          erreur
            ? 'border-2 border-erreur'
            : 'border-[1.5px] border-gris-300 focus-visible:border-2 focus-visible:border-relais',
          className,
        )}
        {...reste}
      />
      {erreur ? (
        <p id={idErreur} role="alert" className="text-xs text-erreur">
          {erreur}
        </p>
      ) : aide ? (
        <p id={idAide} className="text-xs text-gris-500">
          {aide}
        </p>
      ) : null}
    </div>
  )
}