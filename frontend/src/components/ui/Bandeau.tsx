import type { ReactNode } from 'react'
import { cn } from '../../lib/cn'

type Type = 'contact' | 'succes' | 'erreur' | 'hors-connexion'

const styles: Record<Type, string> = {
  contact: 'bg-alerte-fond text-alerte',
  succes: 'bg-succes-fond text-succes',
  erreur: 'bg-erreur-fond text-erreur',
  'hors-connexion': 'bg-gris-700 text-white',
}

type Props = { type?: Type; titre: string; children?: ReactNode }

export default function Bandeau({ type = 'contact', titre, children }: Props) {
  return (
    <div
      role={type === 'erreur' ? 'alert' : 'status'}
      className={cn('flex gap-3 rounded-xl p-3.5 text-[13px]', styles[type])}
    >
      <span aria-hidden="true" className="mt-1.5 size-2.5 flex-none rounded-full bg-current" />
      <div>
        <strong className="block text-sm font-semibold">{titre}</strong>
        {children}
      </div>
    </div>
  )
}