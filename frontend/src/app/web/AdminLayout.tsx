import type { ReactNode } from 'react'
import { NavLink } from 'react-router-dom'
import Logo from '../../components/ui/Logo'
import { cn } from '../../lib/cn'

const NAV = [
  { to: '/admin', label: 'Tableau de bord', exact: true },
  { to: '/admin/comptes', label: 'Comptes à valider', exact: false },
]

const PROCHAINEMENT = ['Alertes', 'Paiements', 'Litiges', 'Journal', 'Paramètres']

export default function AdminLayout({ children }: { children: ReactNode }) {
  return (
    <div className="flex min-h-dvh bg-fond">
      <aside className="flex w-60 flex-none flex-col bg-relais-nuit px-4 py-6">
        <div className="flex items-center gap-2 px-2">
          <Logo taille={36} />
          <span className="text-xl font-bold text-white">Relais Diaspora</span>
        </div>
        <nav aria-label="Navigation admin" className="mt-8 flex flex-col gap-1">
          {NAV.map((item) => (
            <NavLink
              key={item.to}
              to={item.to}
              end={item.exact}
              className={({ isActive }) =>
                cn(
                  'rounded-xl px-3 py-2.5 text-[15px]',
                  isActive
                    ? 'bg-white font-semibold text-relais-nuit'
                    : 'font-medium text-white hover:bg-white/10',
                )
              }
            >
              {item.label}
            </NavLink>
          ))}
          {PROCHAINEMENT.map((label) => (
            <span
              key={label}
              className="cursor-not-allowed px-3 py-2.5 text-[15px] font-medium text-white/40"
              title="Bientôt disponible"
            >
              {label}
            </span>
          ))}
        </nav>
        <p className="mt-auto px-3 text-sm font-medium text-[#DCE4FB]">Responsable</p>
      </aside>
      <main className="min-w-0 flex-1 p-8">{children}</main>
    </div>
  )
}
