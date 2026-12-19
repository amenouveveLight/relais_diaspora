import { Navigate, useNavigate } from 'react-router-dom'
import { useMutation, useQuery } from '@tanstack/react-query'
import { deconnexion, moi, type Utilisateur } from '../api/auth'
import { ErreurApi } from '../api/client'
import { effacerJeton, lireJeton, lireProfil } from '../lib/session'
import { LIBELLES_ROLES, LIBELLES_STATUTS, LIBELLES_VALIDATION } from '../lib/libelles'
import NavBas from '../components/layout/NavBas'
import EnTete from '../components/layout/EnTete'
import Bandeau from '../components/ui/Bandeau'
import Bouton from '../components/ui/Bouton'

function Ligne({ label, valeur }: { label: string; valeur: string }) {
  return (
    <div className="flex flex-col gap-0.5">
      <dt className="text-xs font-semibold uppercase tracking-wide text-gris-500">{label}</dt>
      <dd className="text-sm text-encre">{valeur}</dd>
    </div>
  )
}

export default function Profil() {
  const navigate = useNavigate()
  const jeton = lireJeton()

  const { data, error, isPending } = useQuery({
    queryKey: ['moi'],
    queryFn: () => moi(jeton as string),
    retry: false,
    enabled: Boolean(jeton),
  })

  const sortie = useMutation({
    mutationFn: () => deconnexion(jeton as string),
    onSettled: () => {
      effacerJeton()
      navigate('/connexion', { replace: true })
    },
  })

  if (!jeton) return <Navigate to="/connexion" replace />
  if (error instanceof ErreurApi && error.statut === 401) {
    effacerJeton()
    return <Navigate to="/connexion" replace />
  }

  const profilCache =
    error instanceof ErreurApi && error.statut === 0 ? lireProfil<Utilisateur>() : null
  const utilisateur = data?.data ?? profilCache ?? undefined

  return (
    <main className="mx-auto max-w-md pb-24 lg:max-w-3xl">
      <EnTete
        retour={{ vers: '/app', texte: 'Accueil' }}
        titre="Mon profil"
        sousTitre="Vos informations de compte."
      />
      <div className="flex flex-col gap-4 p-5">
        {isPending && <p className="text-gris-500">Chargement…</p>}
        {error instanceof ErreurApi && !utilisateur && (
          <Bandeau type="erreur" titre="Profil indisponible">
            {error.message}
          </Bandeau>
        )}
        {profilCache && !data && (
          <Bandeau type="hors-connexion" titre="Mode hors connexion">
            Profil affiché depuis ce appareil.
          </Bandeau>
        )}

        {utilisateur && (
          <section className="rounded-carte border-[1.5px] border-gris-200 bg-white p-4">
            <dl className="flex flex-col gap-3">
              <Ligne label="Nom" valeur={utilisateur.nom} />
              <Ligne label="Pseudonyme" valeur={utilisateur.pseudonyme} />
              <Ligne label="E-mail" valeur={utilisateur.email} />
              <Ligne label="Téléphone" valeur={utilisateur.telephone} />
              <Ligne
                label="Rôle"
                valeur={LIBELLES_ROLES[utilisateur.role] ?? utilisateur.role}
              />
              <Ligne
                label="Statut du compte"
                valeur={LIBELLES_STATUTS[utilisateur.statut] ?? utilisateur.statut}
              />
              {utilisateur.role === 'INTERVENANT' && (
                <Ligne
                  label="Validation"
                  valeur={
                    LIBELLES_VALIDATION[utilisateur.validation_intervenant ?? ''] ??
                    'En attente de validation'
                  }
                />
              )}
            </dl>
          </section>
        )}

        <Bouton variante="fantome" chargement={sortie.isPending} onClick={() => sortie.mutate()}>
          Se déconnecter
        </Bouton>
      </div>
      <NavBas />
    </main>
  )
}
