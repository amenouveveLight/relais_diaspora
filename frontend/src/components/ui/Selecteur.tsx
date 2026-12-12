import { cn } from '../../lib/cn'

export type Option<T extends string> = { valeur: T; label: string; detail?: string }

type Props<T extends string> = {
  legend: string
  options: Array<Option<T>>
  valeur: T | ''
  onChoisir: (v: T) => void
}

export default function Selecteur<T extends string>({ legend, options, valeur, onChoisir }: Props<T>) {
  return (
    <fieldset className="flex flex-col gap-2">
      <legend className="text-sm font-semibold text-gris-700">{legend}</legend>
      <div className="grid grid-cols-2 gap-2" role="radiogroup" aria-label={legend}>
        {options.map((o) => {
          const actif = valeur === o.valeur
          return (
            <button
              key={o.valeur}
              type="button"
              role="radio"
              aria-checked={actif}
              onClick={() => onChoisir(o.valeur)}
              className={cn(
                'min-h-14 rounded-carte border-[1.5px] px-3 py-2 text-left transition-colors',
                actif
                  ? 'border-relais bg-relais-fond text-relais-nuit'
                  : 'border-gris-300 bg-white text-encre hover:border-relais',
              )}
            >
              <span className="block text-sm font-semibold">{o.label}</span>
              {o.detail && <span className="block text-xs text-gris-500">{o.detail}</span>}
            </button>
          )
        })}
      </div>
    </fieldset>
  )
}
