import { useEffect } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Navigate, useLocation, useParams } from 'react-router-dom'
import { moi } from '../api/auth'
import { accepterOffre, listerOffres, voirDemande, type StatutOffre, type TypeDemande } from '../api/demandes'
import { ErreurApi } from '../api/client'
import { effacerJeton, lireJeton } from '../lib/session'
import { lireDemandeEnCache, mettreDemandeEnCache } from '../lib/horsLigne'
import NavBas from '../components/layout/NavBas'
import EnTete from '../components/layout/EnTete'
import Bandeau from '../components/ui/Bandeau'
import Bouton from '../components/ui/Bouton'
import BoutonLien from '../components/ui/BoutonLien'
import { cn } from '../lib/cn'

const LIBELLES_TYPES: Record<TypeDemande, string> = {
  COURSE: 'Course',
  SERVICE: 'Service',
  MAISON: 'Maison vide',
  CONSTRUCTION: 'Chantier',
}

const STATUTS_DEMANDE: Record<string, { label: string; classe: string }> = {
  PUBLIEE: { label: 'Publiée', classe: 'bg-relais-fond text-relais-nuit' },
  ATTRIBUEE: { label: 'Attribuée', classe: 'bg-succes-fond text-succes' },
  ANNULEE: { label: 'Annulée', classe: 'bg-erreur-fond text-erreur' },
}

const LIBELLES_DETAILS: Record<string, string> = {
  precision: 'Précisions',
  rendez_vous: 'Rendez-vous souhaité',
  periode: 'Période de garde',
  description_chantier: 'Description du chantier',
}

const STATUTS_OFFRE: Record<StatutOffre, { label: string; classe: string }> = {
  EN_ATTENTE: { label: 'En attente', classe: 'bg-alerte-fond text-alerte' },
  RETENUE: { label: 'Retenue', classe: 'bg-succes-fond text-succes' },
  REFUSEE: { label: 'Refusée', classe: 'bg-erreur-fond text-erreur' },
  RETIREE: { label: 'Retirée', classe: 'bg-gris-200 text-gris-700' },
}

function Ligne({ label, valeur }: { label: string; valeur: string }) {
  return (
    <div className="flex flex-col gap-0.5">
      <dt className="text-xs font-semibold uppercase tracking-wide text-gris-500">{label}</dt>
      <dd className="text-sm text-encre">{valeur}</dd>
    </div>
  )
}

export default function DemandeDetail() {
  const { id } = useParams<{ id: string }>()
  const demandeId = Number(id)
  const jeton = lireJeton()
  const client = useQueryClient()
  const location = useLocation()

  const profil = useQuery({
    queryKey: ['moi'],
    queryFn: () => moi(jeton as string),
    retry: false,
    enabled: Boolean(jeton) && Number.isInteger(demandeId),
  })

  const { data, error, isPending } = useQuery({
    queryKey: ['demande', demandeId],
    queryFn: () => voirDemande(jeton as string, demandeId),
    retry: false,
    enabled: Number.isInteger(demandeId),
  })

  const horsLigne = error instanceof ErreurApi && error.statut === 0

  const cache = useQuery({
    queryKey: ['demande-cache', demandeId],
    queryFn: () => lireDemandeEnCache(demandeId).catch(() => undefined),
    enabled: horsLigne && Number.isInteger(demandeId),
    retry: false,
    staleTime: Infinity,
  })

  useEffect(() => {
    if (data?.data) void mettreDemandeEnCache(data.data).catch(() => undefined)
  }, [data])

  // Le backend réserve la liste des offres au demandeur : un 403 signifie « pas le propriétaire ».
  const offres = useQuery({
    queryKey: ['offres', demandeId],
    queryFn: () => listerOffres(jeton as string, demandeId),
    retry: false,
    enabled: Number.isInteger(demandeId) && !horsLigne,
  })
  const estProprietaire = Array.isArray(offres.data?.data)

  const choix = useMutation({
    mutationFn: (offreId: number) => accepterOffre(jeton as string, offreId),
    onSuccess: () => {
      client.invalidateQueries({ queryKey: ['demande', demandeId] })
      client.invalidateQueries({ queryKey: ['offres', demandeId] })
    },
  })

  if (!jeton || !Number.isInteger(demandeId)) return <Navigate to="/connexion" replace />
  if (error instanceof ErreurApi && error.statut === 401) {
    effacerJeton()
    return <Navigate to="/connexion" replace />
  }

  const demande = data?.data ?? cache.data
  const statutDemande = demande ? (STATUTS_DEMANDE[demande.statut] ?? STATUTS_DEMANDE.PUBLIEE) : null
  const detailsVisibles = demande?.details
    ? Object.entries(demande.details).filter((entry): entry is [string, string] => typeof entry[1] === 'string' && entry[1] !== '')
    : []

  const utilisateur = profil.data?.data
  const estIntervenant = utilisateur?.role === 'INTERVENANT'
  const estValide = utilisateur?.validation_intervenant === 'VALIDE'
  const peutProposer = estIntervenant && estValide && demande?.statut === 'PUBLIEE' && !horsLigne
  const offreDeposee = (location.state as { offreDeposee?: boolean } | null)?.offreDeposee === true

  return (
    <main className="mx-auto max-w-md pb-24 lg:max-w-3xl">
      <EnTete
        retour={{ vers: '/app/demandes', texte: 'Demandes' }}
        titre={demande?.titre ?? 'Demande'}
        sousTitre={demande ? `${LIBELLES_TYPES[demande.type]} · ${demande.lieu}` : undefined}
      />
      <div className="flex flex-col gap-4 p-5">
        {isPending && <p className="text-gris-500">Chargement…</p>}
        {horsLigne && (
          <Bandeau type="hors-connexion" titre="Mode hors connexion">
            {demande
              ? 'Mission enregistrée sur cet appareil. Les offres et actions sont indisponibles hors connexion.'
              : 'Le serveur est injoignable et cette mission n’est pas enregistrée sur cet appareil.'}
          </Bandeau>
        )}
        {error instanceof ErreurApi && !horsLigne && (
          <Bandeau type="erreur" titre="Demande indisponible">
            {error.statut === 404 ? 'Cette demande n’existe pas.' : error.message}
          </Bandeau>
        )}
        {offreDeposee && (
          <Bandeau type="succes" titre="Offre envoyée">
            Votre proposition a été transmise au client. Vous serez contacté via la messagerie.
          </Bandeau>
        )}
        {estIntervenant && !estValide && demande?.statut === 'PUBLIEE' && (
          <Bandeau titre="Validation en cours">
            Votre compte intervenant doit être validé par un responsable pour proposer des offres.
          </Bandeau>
        )}

        {demande && statutDemande && (
          <>
            <div className="flex gap-2">
              <span className={cn('rounded-full px-2.5 py-1 text-xs font-semibold', statutDemande.classe)}>
                {statutDemande.label}
              </span>
              <span className="rounded-full bg-relais-fond px-2.5 py-1 text-xs font-semibold text-relais-nuit">
                {LIBELLES_TYPES[demande.type]}
              </span>
            </div>

            <section className="rounded-carte border-[1.5px] border-gris-200 bg-white p-4">
              <h2 className="mb-3 text-sm font-semibold text-gris-700">Mission</h2>
              <dl className="flex flex-col gap-3">
                <Ligne label="Description" valeur={demande.description} />
                <Ligne label="Lieu" valeur={demande.lieu} />
                {demande.budget_max && <Ligne label="Budget" valeur={`${demande.budget_max.toLocaleString('fr-FR')} FCFA`} />}
                {demande.delai_souhaite && <Ligne label="Délai souhaité" valeur={new Date(`${demande.delai_souhaite}T00:00:00`).toLocaleDateString('fr-FR')} />}
                {demande.adresse_precise && (
                  <Ligne label="Adresse précise" valeur={demande.adresse_precise} />
                )}
                {detailsVisibles.map(([cle, valeur]) => (
                  <Ligne key={cle} label={LIBELLES_DETAILS[cle] ?? cle} valeur={valeur} />
                ))}
              </dl>
            </section>

            {demande.lignes && demande.lignes.length > 0 && (
              <section className="rounded-carte border-[1.5px] border-gris-200 bg-white p-4">
                <h2 className="mb-3 text-sm font-semibold text-gris-700">Articles</h2>
                <ul className="flex flex-col gap-2">
                  {demande.lignes.map((l, i) => (
                    <li key={i} className="flex justify-between gap-2 text-sm">
                      <span>{l.libelle} × {l.quantite}</span>
                      {l.prix_max && <span className="text-gris-500">{l.prix_max.toLocaleString('fr-FR')} FCFA</span>}
                    </li>
                  ))}
                </ul>
              </section>
            )}

            {peutProposer && (
              <BoutonLien to={`/app/demandes/${demandeId}/offre`} variante="secondaire">
                Faire une offre
              </BoutonLien>
            )}

            {estProprietaire && (
              <section className="flex flex-col gap-3">
                <h2 className="text-sm font-semibold text-gris-700">
                  Offres reçues ({offres.data?.data.length ?? 0})
                </h2>
                {offres.data?.data.length === 0 && (
                  <Bandeau titre="Aucune offre">Les intervenants n’ont pas encore répondu.</Bandeau>
                )}
                {offres.data?.data.map((o) => {
                  const statut = STATUTS_OFFRE[o.statut]
                  const peutChoisir = o.statut === 'EN_ATTENTE' && demande.statut === 'PUBLIEE'
                  return (
                    <article key={o.id_offre} className="rounded-carte border-[1.5px] border-gris-200 bg-white p-4">
                      <div className="flex items-start justify-between gap-2">
                        <p className="text-sm font-semibold">Intervenant #{o.intervenant_id}</p>
                        <span className={cn('flex-none rounded-full px-2 py-0.5 text-xs font-semibold', statut.classe)}>
                          {statut.label}
                        </span>
                      </div>
                      <p className="mt-2 text-sm text-gris-700">{o.proposition}</p>
                      <p className="mt-2 text-sm font-semibold text-encre">
                        {o.montant.toLocaleString('fr-FR')} FCFA · {o.delai_jours} j
                      </p>
                      {peutChoisir && (
                        <Bouton
                          className="mt-3"
                          chargement={choix.isPending && choix.variables === o.id_offre}
                          onClick={() => choix.mutate(o.id_offre)}
                        >
                          Choisir cette offre
                        </Bouton>
                      )}
                    </article>
                  )
                })}
                {choix.isError && choix.error instanceof ErreurApi && (
                  <Bandeau type="erreur" titre="Choix impossible">
                    {choix.error.message}
                  </Bandeau>
                )}
              </section>
            )}

            {offres.isError && !(offres.error instanceof ErreurApi && offres.error.statut === 403) && (
              <Bandeau type="erreur" titre="Offres indisponibles">
                {offres.error instanceof ErreurApi ? offres.error.message : 'Une erreur est survenue.'}
              </Bandeau>
            )}
          </>
        )}
      </div>
      <NavBas />
    </main>
  )
}
