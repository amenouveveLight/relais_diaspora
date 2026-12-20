import { useQuery } from '@tanstack/react-query'
import { Link, useLocation } from 'react-router-dom'
import { moi, type Utilisateur } from '../../api/auth'
import { ErreurApi } from '../../api/client'
import { lireJeton, lireProfil } from '../../lib/session'
import { useEnLigne } from '../../lib/horsLigne'
import { cn } from '../../lib/cn'

export default function NavBas() {
  const { pathname } = useLocation()
  const jeton = lireJeton()
  const enLigne = useEnLigne()

  const { data, error } = useQuery({
    queryKey: ['moi'],
    queryFn: () => moi(jeton as string),
    retry: false,
    enabled: Boolean(jeton),
    staleTime: 60_000,
  })
  const role =
    data?.data.role ??
    (error instanceof ErreurApi && error.statut === 0
      ? lireProfil<Utilisateur>()?.role
      : undefined)
  const estClient = role === 'CLIENT'

  const items = [
    { to: '/app', label: 'Accueil', actif: pathname === '/app' },
    {
      to: '/app/demandes',
      label: 'Missions',
      actif: pathname.startsWith('/app/demandes') && !pathname.endsWith('/nouvelle') && !pathname.endsWith('/offre'),
    },
    ...(estClient
      ? [{ to: '/app/demandes/nouvelle', label: 'Publier', actif: pathname === '/app/demandes/nouvelle' }]
      : []),
    { to: '/app/profil', label: 'Profil', actif: pathname === '/app/profil' },
  ]

  return (
    <nav
      aria-label="Navigation principale"
      className="fixed inset-x-0 bottom-0 z-10 border-t border-gris-200 bg-white pb-[env(safe-area-inset-bottom)] lg:hidden"
    >
      {!enLigne && (
        <p className="bg-gris-700 px-4 py-1.5 text-center text-xs font-semibold text-white">
          Hors connexion — les données affichées peuvent être obsolètes.
        </p>
      )}
      <ul className="mx-auto flex max-w-md lg:max-w-5xl">
        {items.map((item) => (
          <li key={item.to} className="flex-1">
            <Link
              to={item.to}
              aria-current={item.actif ? 'page' : undefined}
              className={cn(
                'flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs font-semibold',
                item.actif ? 'text-relais' : 'text-gris-500',
              )}
            >
              {item.label}
            </Link>
          </li>
        ))}
      </ul>
    </nav>
  )
}
