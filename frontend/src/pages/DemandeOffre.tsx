import { useMutation, useQuery } from '@tanstack/react-query'
import { useState, type FormEvent } from 'react'
import { Navigate, useLocation, useNavigate, useParams } from 'react-router-dom'
import { moi } from '../api/auth'
import { deposerOffre, voirDemande, type CorpsOffre } from '../api/demandes'
import { ErreurApi, messageChamp } from '../api/client'
import { effacerJeton, lireJeton } from '../lib/session'
import NavBas from '../components/layout/NavBas'
import EnTete from '../components/layout/EnTete'
import Bandeau from '../components/ui/Bandeau'
import Bouton from '../components/ui/Bouton'
import Champ from '../components/ui/Champ'
import ZoneTexte from '../components/ui/ZoneTexte'

type Erreurs = Partial<Record<keyof CorpsOffre, string>>

export default function DemandeOffre() {
  const { id } = useParams<{ id: string }>()
  const demandeId = Number(id)
  const jeton = lireJeton()
  const navigate = useNavigate()
  const location = useLocation()

  const [proposition, setProposition] = useState('')
  const [montant, setMontant] = useState('')
  const [delai, setDelai] = useState('')
  const [erreurs, setErreurs] = useState<Erreurs>({})
  const [messageGlobal, setMessageGlobal] = useState<string | null>(null)

  const profil = useQuery({
    queryKey: ['moi'],
    queryFn: () => moi(jeton as string),
    retry: false,
    enabled: Boolean(jeton) && Number.isInteger(demandeId),
  })

  const demande = useQuery({
    queryKey: ['demande', demandeId],
    queryFn: () => voirDemande(jeton as string, demandeId),
    retry: false,
    enabled: Boolean(jeton) && Number.isInteger(demandeId),
  })

  const mutation = useMutation({
    mutationFn: (corps: CorpsOffre) => deposerOffre(jeton as string, demandeId, corps),
    onSuccess: () =>
      navigate(`/app/demandes/${demandeId}`, {
        replace: true,
        state: { offreDeposee: true },
      }),
    onError: (e) => {
      if (e instanceof ErreurApi && e.statut === 422) {
        setErreurs({
          proposition: messageChamp(e, 'proposition', ''),
          montant: messageChamp(e, 'montant', ''),
          delai_jours: messageChamp(e, 'delai_jours', ''),
        })
      } else if (e instanceof ErreurApi && e.statut === 401) {
        effacerJeton()
        navigate('/connexion', { replace: true })
      } else {
        setMessageGlobal(e instanceof ErreurApi ? e.message : 'Une erreur est survenue.')
      }
    },
  })

  if (!jeton || !Number.isInteger(demandeId)) return <Navigate to="/connexion" replace />

  const utilisateur = profil.data?.data
  const estIntervenant = utilisateur?.role === 'INTERVENANT'
  const estValide = utilisateur?.validation_intervenant === 'VALIDE'
  const mission = demande.data?.data
  const budget = mission?.budget_max ?? null

  function entier(texte: string): number | null {
    if (!texte.trim()) return null
    const n = Number(texte)
    return Number.isInteger(n) ? n : null
  }

  function valider(): Erreurs {
    const r: Erreurs = {}
    if (!proposition.trim()) r.proposition = 'Décrivez votre proposition.'
    else if (proposition.trim().length > 2000) r.proposition = 'Texte trop long (2000 caractères max).'

    const m = entier(montant)
    if (m === null || m < 1) r.montant = 'Montant entier ≥ 1 requis (FCFA).'
    else if (budget !== null && m > budget) r.montant = `Au-dessus du budget plafond (${budget.toLocaleString('fr-FR')} FCFA).`

    const d = entier(delai)
    if (d === null || d < 1 || d > 365) r.delai_jours = 'Délai entre 1 et 365 jours.'
    return r
  }

  function envoyer(e: FormEvent) {
    e.preventDefault()
    setMessageGlobal(null)
    const r = valider()
    setErreurs(r)
    if (Object.values(r).some(Boolean)) return
    mutation.mutate({
      proposition: proposition.trim(),
      montant: entier(montant) as number,
      delai_jours: entier(delai) as number,
    })
  }

  const retour = (location.state as { retour?: string } | null)?.retour ?? `/app/demandes/${demandeId}`

  return (
    <main className="mx-auto max-w-md pb-24 lg:max-w-5xl">
      <EnTete
        retour={{ vers: retour, texte: 'Mission' }}
        titre="Votre offre"
        sousTitre={mission ? `${mission.titre} · ${mission.lieu}` : 'Proposez prix et délai.'}
      />
      <form onSubmit={envoyer} noValidate className="flex flex-col gap-4 p-5">
        {profil.isSuccess && !estIntervenant && (
          <Bandeau type="erreur" titre="Réservé aux intervenants">
            Seul un compte intervenant validé peut proposer une offre.
          </Bandeau>
        )}
        {estIntervenant && !estValide && (
          <Bandeau titre="Validation en cours">
            Votre compte intervenant doit être validé par un responsable avant de proposer des
            offres.
          </Bandeau>
        )}
        {mission && mission.statut !== 'PUBLIEE' && (
          <Bandeau type="erreur" titre="Mission fermée">
            Cette mission n’accepte plus d’offres.
          </Bandeau>
        )}
        {budget !== null && (
          <Bandeau titre="Budget plafond">
            Le client a fixé un budget de {budget.toLocaleString('fr-FR')} FCFA maximum.
          </Bandeau>
        )}

        <ZoneTexte
          label="Votre proposition"
          placeholder="Présentez votre approche, vos disponibilités, vos références…"
          value={proposition}
          onChange={(e) => setProposition(e.target.value)}
          erreur={erreurs.proposition}
          aide="Visible par le client. N’échangez jamais de coordonnées."
        />
        <div className="grid grid-cols-2 gap-3">
          <Champ
            label="Montant (FCFA)"
            type="number"
            inputMode="numeric"
            min={1}
            value={montant}
            onChange={(e) => setMontant(e.target.value)}
            erreur={erreurs.montant}
          />
          <Champ
            label="Délai (jours)"
            type="number"
            inputMode="numeric"
            min={1}
            max={365}
            value={delai}
            onChange={(e) => setDelai(e.target.value)}
            erreur={erreurs.delai_jours}
          />
        </div>

        {messageGlobal && (
          <Bandeau type="erreur" titre="Envoi impossible">
            {messageGlobal}
          </Bandeau>
        )}
        <Bouton
          type="submit"
          chargement={mutation.isPending}
          disabled={!estIntervenant || !estValide || mission?.statut !== 'PUBLIEE'}
        >
          Envoyer mon offre
        </Bouton>
      </form>
      <NavBas />
    </main>
  )
}
