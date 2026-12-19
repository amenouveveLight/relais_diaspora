import { Navigate, useNavigate } from 'react-router-dom'
import { ErreurApi } from '../api/client'
import NavBas from '../components/layout/NavBas'
import EnTete from '../components/layout/EnTete'
import Bandeau from '../components/ui/Bandeau'
import Bouton from '../components/ui/Bouton'
import BoutonLien from '../components/ui/BoutonLien'
import { effacerJeton, lireJeton, lireProfil } from '../lib/session'
import { useMutation, useQuery } from '@tanstack/react-query'
import { deconnexion, moi, type Utilisateur } from '../api/auth'
import { LIBELLES_ROLES } from '../lib/libelles'

function StatutIntervenant({ statut }: { statut: string | null }) {
  if (statut === 'VALIDE') {
    return (
      <Bandeau type="succes" titre="Compte validé">
        Vous pouvez proposer des offres sur les missions publiées.
      </Bandeau>
    )
  }
  if (statut === 'REFUSE') {
    return (
      <Bandeau type="erreur" titre="Validation refusée">
        Votre inscription intervenant a été refusée. Contactez le support.
      </Bandeau>
    )
  }
  return (
    <Bandeau titre="Validation en cours">
      Un responsable examine votre inscription. Vous pourrez proposer des offres dès sa validation.
    </Bandeau>
  )
}

export default function AccueilClient() {
  const navigate = useNavigate()
  const { data, error, isPending } = useQuery({
    queryKey: ['moi'],
    queryFn: () => moi(lireJeton() as string),
    retry: false,
  })
  const sortie = useMutation({
    mutationFn: () => deconnexion(lireJeton() as string),
    onSettled: () => {
      effacerJeton()
      navigate('/connexion', { replace: true })
    },
  })

  if (error instanceof ErreurApi && error.statut === 401) {
    effacerJeton()
    return <Navigate to="/connexion" replace />
  }

  const profilCache =
    error instanceof ErreurApi && error.statut === 0 ? lireProfil<Utilisateur>() : null
  const utilisateur = data?.data ?? profilCache ?? undefined
  const role = utilisateur?.role

  return (
    <main className="mx-auto max-w-md pb-24 lg:max-w-3xl">
      <EnTete
        titre={utilisateur ? `Bonjour, ${utilisateur.pseudonyme}` : 'Bonjour'}
        sousTitre="Vos missions au pays"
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
            Profil affiché depuis ce appareil. Certaines actions sont indisponibles.
          </Bandeau>
        )}
        {utilisateur && (
          <>
            <p className="text-sm text-gris-500">
              Connecté en tant que <strong>{LIBELLES_ROLES[role ?? ''] ?? role}</strong>.
            </p>

            {role === 'CLIENT' && (
              <>
                <BoutonLien to="/app/demandes/nouvelle">Publier une demande</BoutonLien>
                <BoutonLien to="/app/demandes" variante="secondaire">
                  Voir les demandes
                </BoutonLien>
              </>
            )}

            {role === 'INTERVENANT' && (
              <>
                <StatutIntervenant statut={utilisateur.validation_intervenant ?? null} />
                <BoutonLien to="/app/demandes" variante="secondaire">
                  Voir les missions
                </BoutonLien>
              </>
            )}

            {(role === 'RESPONSABLE' || role === 'ADMINISTRATEUR' || role === 'ADMIN') && (
              <Bandeau titre="Espace responsable">
                Le back-office des validations et litiges arrive prochainement.
              </Bandeau>
            )}
          </>
        )}

        <BoutonLien to="/app/profil" variante="secondaire">
          Mon profil
        </BoutonLien>
        <Bouton variante="fantome" chargement={sortie.isPending} onClick={() => sortie.mutate()}>
          Se déconnecter
        </Bouton>
      </div>
      <NavBas />
    </main>
  )
}
