import { useEffect } from 'react'
import { useInfiniteQuery, useQuery } from '@tanstack/react-query'
import { Navigate, Link, useSearchParams } from 'react-router-dom'
import { listerDemandes, type Demande, type TypeDemande } from '../api/demandes'
import { effacerJeton, lireJeton } from '../lib/session'
import { lireDemandesEnCache, mettreDemandesEnCache } from '../lib/horsLigne'
import { ErreurApi } from '../api/client'
import NavBas from '../components/layout/NavBas'
import EnTete from '../components/layout/EnTete'
import Bandeau from '../components/ui/Bandeau'
import Bouton from '../components/ui/Bouton'
import BoutonLien from '../components/ui/BoutonLien'
import { cn } from '../lib/cn'

const TYPES: Array<{ valeur: TypeDemande | ''; label: string }> = [
  { valeur: '', label: 'Toutes' },
  { valeur: 'COURSE', label: 'Courses' },
  { valeur: 'SERVICE', label: 'Services' },
  { valeur: 'MAISON', label: 'Maisons' },
  { valeur: 'CONSTRUCTION', label: 'Chantier' },
]

const LIBELLES_TYPES: Record<TypeDemande, string> = {
  COURSE: 'Course',
  SERVICE: 'Service',
  MAISON: 'Maison',
  CONSTRUCTION: 'Construction',
}

const STATUTS: Record<string, { label: string; classe: string }> = {
  PUBLIEE: { label: 'Ouverte', classe: 'bg-relais-fond text-relais-nuit' },
  ATTRIBUEE: { label: 'Attribuée', classe: 'bg-succes-fond text-succes' },
  ANNULEE: { label: 'Annulée', classe: 'bg-erreur-fond text-erreur' },
}

export default function Demandes() {
  const jeton = lireJeton()
  const [parametres] = useSearchParams()
  const brut = parametres.get('type')
  const type = TYPES.some((t) => t.valeur === brut) ? (brut as TypeDemande) : undefined

  const { data, error, isPending, fetchNextPage, hasNextPage, isFetchingNextPage } =
    useInfiniteQuery({
      queryKey: ['demandes', type ?? 'toutes'],
      queryFn: ({ pageParam }) => listerDemandes(jeton as string, type ?? undefined, pageParam),
      initialPageParam: 1,
      getNextPageParam: (page) =>
        page.meta && page.meta.current_page < page.meta.last_page
          ? page.meta.current_page + 1
          : undefined,
      retry: false,
    })

  const horsLigne = !data && error instanceof ErreurApi && error.statut === 0

  const cache = useQuery({
    queryKey: ['demandes-cache', type ?? 'toutes'],
    queryFn: () =>
      lireDemandesEnCache()
        .then((toutes) => ({ data: type ? toutes.filter((d) => d.type === type) : toutes }))
        .catch(() => ({ data: [] as Demande[] })),
    enabled: horsLigne,
    retry: false,
    staleTime: Infinity,
  })

  const enLigne = data?.pages.flatMap((p) => p.data) ?? []

  useEffect(() => {
    const toutes = data?.pages.flatMap((p) => p.data) ?? []
    if (toutes.length) void mettreDemandesEnCache(toutes).catch(() => undefined)
  }, [data])

  if (error instanceof ErreurApi && error.statut === 401) {
    effacerJeton()
    return <Navigate to="/connexion" replace />
  }

  const liste = horsLigne ? cache.data?.data : enLigne

  return (
    <main className="mx-auto max-w-md pb-24 lg:max-w-5xl">
      <EnTete
        retour={{ vers: '/app', texte: 'Accueil' }}
        titre="Demandes"
        sousTitre="Les missions publiées au pays."
      />
      <div className="flex flex-col gap-4 p-5">
        <nav aria-label="Filtrer par type" className="flex flex-wrap gap-2">
          {TYPES.map((t) => (
            <Link
              key={t.valeur}
              to={t.valeur ? `/app/demandes?type=${t.valeur}` : '/app/demandes'}
              aria-current={type === t.valeur || (!type && !t.valeur) ? 'page' : undefined}
              className={cn(
                'min-h-9 rounded-full border px-3 py-1.5 text-sm font-semibold',
                type === t.valeur || (!type && !t.valeur)
                  ? 'border-relais bg-relais text-white'
                  : 'border-gris-300 bg-white text-gris-700',
              )}
            >
              {t.label}
            </Link>
          ))}
        </nav>

        {isPending && <p className="text-gris-500">Chargement…</p>}
        {horsLigne && (
          <Bandeau type="hors-connexion" titre="Hors connexion">
            Vos missions restent consultables. Voici celles enregistrées sur cet appareil.
          </Bandeau>
        )}
        {error instanceof ErreurApi && !horsLigne && (
          <Bandeau type="erreur" titre="Chargement impossible">
            {error.message}
          </Bandeau>
        )}
        {horsLigne && cache.data?.data.length === 0 && (
          <Bandeau titre="Aucune mission enregistrée">
            Connectez-vous une première fois pour enregistrer les missions sur cet appareil.
          </Bandeau>
        )}
        {!horsLigne && !isPending && !error && enLigne.length === 0 && (
          <Bandeau titre="Aucune demande pour l’instant">
            Publiez votre première demande en moins de 3 minutes.
          </Bandeau>
        )}

        <ul className="grid gap-3 lg:grid-cols-2 xl:grid-cols-3">
          {liste?.map((d) => {
            const statut = STATUTS[d.statut] ?? STATUTS.PUBLIEE
            return (
              <li key={d.id_demande}>
                <Link
                  to={`/app/demandes/${d.id_demande}`}
                  className="block rounded-carte border-[1.5px] border-gris-200 bg-white p-4 transition-colors hover:border-relais"
                >
                  <div className="flex items-start justify-between gap-2">
                    <p className="font-semibold text-encre">{d.titre}</p>
                    <span className={cn('flex-none rounded-full px-2 py-0.5 text-xs font-semibold', statut.classe)}>
                      {statut.label}
                    </span>
                  </div>
                  <p className="mt-1 text-xs font-semibold uppercase tracking-wide text-relais">
                    {LIBELLES_TYPES[d.type]}
                  </p>
                  {(() => {
                    const montant = d.budget_max
                      ? `${d.budget_max.toLocaleString('fr-FR')} FCFA max`
                      : d.type === 'CONSTRUCTION'
                        ? 'Devis requis'
                        : null
                    return montant ? (
                      <p className="mt-1 text-sm font-semibold text-encre">{montant}</p>
                    ) : null
                  })()}
                  <p className="mt-0.5 text-xs text-gris-500">
                    {d.lieu}
                    {d.delai_souhaite
                      ? ` · pour le ${new Date(`${d.delai_souhaite}T00:00:00`).toLocaleDateString('fr-FR')}`
                      : ''}
                  </p>
                </Link>
              </li>
            )
          })}
        </ul>

        {hasNextPage && (
          <Bouton
            variante="secondaire"
            chargement={isFetchingNextPage}
            onClick={() => void fetchNextPage()}
          >
            Charger plus de missions
          </Bouton>
        )}

        <BoutonLien to="/app/demandes/nouvelle" variante="secondaire">
          Publier une demande
        </BoutonLien>
      </div>
      <NavBas />
    </main>
  )
}
