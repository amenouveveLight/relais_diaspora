import { useQuery } from '@tanstack/react-query'
import { Navigate, useNavigate } from 'react-router-dom'
import { moi } from '../api/auth'
import { ErreurApi } from '../api/client'
import EnTete from '../components/layout/EnTete'
import Bouton from '../components/ui/Bouton'
import { effacerJeton, lireJeton } from '../lib/session'

export default function AccueilClient() {
  const navigate = useNavigate()
  const { data, error, isPending } = useQuery({
    queryKey: ['moi'],
    queryFn: () => moi(lireJeton() as string),
    retry: false,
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
        {data && <p>Connecté en tant que {data.data.role}.</p>}
        <Bouton
          variante="secondaire"
          onClick={() => {
            effacerJeton()
            navigate('/connexion', { replace: true })
          }}
        >
          Se déconnecter
        </Bouton>
      </div>
    </main>
  )
}