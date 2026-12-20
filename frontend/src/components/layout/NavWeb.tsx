import { useQuery } from '@tanstack/react-query'
import { Link, useLocation } from 'react-router-dom'
import { moi, type Utilisateur } from '../../api/auth'
import { ErreurApi } from '../../api/client'
import { lireJeton, lireProfil } from '../../lib/session'
import { useEnLigne } from '../../lib/horsLigne'
import { cn } from '../../lib/cn'
import Logo from '../ui/Logo'

export default function NavWeb() {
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
    <aside className="hidden w-60 flex-none flex-col border-r border-gris-200 bg-white px-4 py-6 lg:flex">
      <Link to="/app" className="flex items-center gap-2 px-2">
        <Logo taille={36} />
        <span className="text-base font-bold text-relais-nuit">Relais Diaspora</span>
      </Link>
      {!enLigne && (
        <p className="mt-4 rounded-xl bg-gris-700 px-3 py-2 text-center text-xs font-semibold text-white">
          Hors connexion — données possiblement obsolètes.
        </p>
      )}
      <nav aria-label="Navigation principale" className="mt-8 flex flex-col gap-1">
        {items.map((item) => (
          <Link
            key={item.to}
            to={item.to}
            aria-current={item.actif ? 'page' : undefined}
            className={cn(
              'rounded-xl px-3 py-2.5 text-[15px]',
              item.actif
                ? 'bg-relais-fond font-semibold text-relais-nuit'
                : 'font-medium text-gris-700 hover:bg-gris-200',
            )}
          >
            {item.label}
          </Link>
        ))}
      </nav>
    </aside>
  )
}
