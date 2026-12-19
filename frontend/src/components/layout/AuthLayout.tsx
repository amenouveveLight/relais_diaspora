import type { ReactNode } from 'react'
import Logo from '../ui/Logo'

const ATOUTS = [
  'Courses, services, maisons et chantiers au pays',
  'Offres comparées et acceptées en toute transparence',
  'Contacts jamais partagés entre membres',
]

type Props = {
  children: ReactNode
  titre?: string
  sousTitre?: string
}

export default function AuthLayout({ children, titre, sousTitre }: Props) {
  return (
    <main className="min-h-dvh lg:grid lg:grid-cols-[2fr_3fr]">
      <aside className="hidden flex-col justify-between bg-gradient-to-br from-relais-nuit via-relais to-[#123a9e] p-10 text-white lg:flex xl:p-14">
        <Logo taille={44} />
        <div className="max-w-md">
          <h2 className="text-3xl font-bold leading-tight xl:text-4xl">
            Commandez, suivez et payez à distance
          </h2>
          <p className="mt-4 text-white/80">
            Une plateforme simple pour confier vos missions au pays, en toute confiance.
          </p>
          <ul className="mt-8 flex flex-col gap-3 text-sm">
            {ATOUTS.map((a) => (
              <li key={a} className="flex items-start gap-3">
                <span aria-hidden="true" className="mt-0.5 text-soleil">
                  ✓
                </span>
                <span>{a}</span>
              </li>
            ))}
          </ul>
        </div>
        <p className="text-xs text-white/60">Paiements simulés · Données protégées</p>
      </aside>

      <div className="flex min-h-dvh flex-col">
        {titre && (
          <div className="hidden px-8 pt-10 lg:block xl:px-14">
            <h1 className="text-2xl font-bold text-encre">{titre}</h1>
            {sousTitre && <p className="mt-1 text-sm text-gris-500">{sousTitre}</p>}
          </div>
        )}
        <div className="flex flex-1 flex-col">{children}</div>
      </div>
    </main>
  )
}
