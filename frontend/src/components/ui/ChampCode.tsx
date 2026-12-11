import { useRef } from 'react'
import { cn } from '../../lib/cn'

type Props = {
  valeur: string
  onChange: (valeur: string) => void
  longueur?: number
  erreur?: boolean
  disabled?: boolean
}

export default function ChampCode({ valeur, onChange, longueur = 6, erreur, disabled }: Props) {
  const cases = useRef<Array<HTMLInputElement | null>>([])
  const chiffres = Array.from({ length: longueur }, (_, i) => valeur[i] ?? '')

  function aller(i: number) {
    cases.current[Math.max(0, Math.min(i, longueur - 1))]?.focus()
  }

  function saisir(i: number, texte: string) {
    const nouveaux = texte.replace(/\D/g, '')
    if (!nouveaux) {
      onChange(valeur.slice(0, i) + valeur.slice(i + 1))
      return
    }
    const suite = (valeur.slice(0, i) + nouveaux).slice(0, longueur)
    onChange(suite)
    aller(suite.length)
  }

  return (
    <div role="group" aria-label="Code à 6 chiffres" className="flex gap-2">
      {chiffres.map((c, i) => (
        <input
          key={i}
          ref={(el) => {
            cases.current[i] = el
          }}
          value={c}
          disabled={disabled}
          inputMode="numeric"
          autoComplete={i === 0 ? 'one-time-code' : 'off'}
          aria-label={`Chiffre ${i + 1}`}
          aria-invalid={erreur || undefined}
          onChange={(e) => saisir(i, e.target.value)}
          onKeyDown={(e) => {
            if (e.key === 'Backspace' && !chiffres[i] && i > 0) {
              e.preventDefault()
              onChange(valeur.slice(0, i - 1))
              aller(i - 1)
            }
          }}
          onPaste={(e) => {
            e.preventDefault()
            const collé = e.clipboardData.getData('text').replace(/\D/g, '').slice(0, longueur)
            onChange(collé)
            aller(collé.length)
          }}
          onFocus={(e) => e.target.select()}
          className={cn(
            'min-h-13 w-full min-w-0 rounded-champ bg-white text-center text-[22px] font-semibold text-encre disabled:bg-gris-200',
            erreur
              ? 'border-2 border-erreur'
              : 'border-[1.5px] border-gris-300 focus-visible:border-2 focus-visible:border-relais',
          )}
        />
      ))}
    </div>
  )
}