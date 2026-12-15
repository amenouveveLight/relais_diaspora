
import { Navigate, useNavigate } from 'react-router-dom'
import { ErreurApi } from '../api/client'
import EnTete from '../components/layout/EnTete'
import Bouton from '../components/ui/Bouton'
import BoutonLien from '../components/ui/BoutonLien'
import { effacerJeton, lireJeton } from '../lib/session'
import { useMutation, useQuery } from '@tanstack/react-query'
import { deconnexion, moi } from '../api/auth'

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

  return (
    <main className="mx-auto max-w-md pb-10">
      <EnTete
        titre={data ? `Bonjour, ${data.data.pseudonyme}` : 'Bonjour'}
        sousTitre="Vos missions au pays"
      />
      <div className="flex flex-col gap-4 p-5">
        {isPending && <p className="text-gris-500">Chargement…</p>}
        {data && (
          <>
            <p>Connecté en tant que {data.data.role}.</p>
            <BoutonLien to="/app/demandes">Voir les demandes</BoutonLien>
            {data.data.role === 'CLIENT' && (
              <BoutonLien to="/app/demandes/nouvelle" variante="secondaire">
                Publier une demande
              </BoutonLien>
            )}
          </>
        )}
        <Bouton variante="fantome" chargement={sortie.isPending} onClick={() => sortie.mutate()}>
          Se déconnecter
        </Bouton>
      </div>
    </main>
  )
}