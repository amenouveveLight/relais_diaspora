import { useMutation } from '@tanstack/react-query'
import { useEffect, useState, type FormEvent } from 'react'
import { Link, Navigate, useLocation, useNavigate } from 'react-router-dom'
import { connexion, moi, verifierOtp } from '../api/auth'
import { ErreurApi } from '../api/client'
import EnTete from '../components/layout/EnTete'
import AuthLayout from '../components/layout/AuthLayout'
import Bandeau from '../components/ui/Bandeau'
import Bouton from '../components/ui/Bouton'
import ChampCode from '../components/ui/ChampCode'
import { ecrireJeton } from '../lib/session'
import { useEstDesktop } from '../lib/useMediaQuery'

const ATTENTE_RENVOI = 45

export default function Otp() {
  const { state } = useLocation()
  const navigate = useNavigate()
  const email: string | undefined = state?.email
  const motDePasse: string | undefined = state?.motDePasse
  const desktop = useEstDesktop()
  const [code, setCode] = useState('')
  const [erreur, setErreur] = useState<string | null>(null)
  const [attente, setAttente] = useState(ATTENTE_RENVOI)

  useEffect(() => {
    if (attente <= 0) return
    const minuteur = setInterval(() => setAttente((s) => Math.max(0, s - 1)), 1000)
    return () => clearInterval(minuteur)
  }, [attente])

  const renvoi = useMutation({
    mutationFn: connexion,
    onSuccess: () => setAttente(ATTENTE_RENVOI),
    onError: (e) => {
      setErreur(e instanceof ErreurApi ? e.message : 'Une erreur est survenue.')
    },
  })

  const mutation = useMutation({
    mutationFn: verifierOtp,
    onSuccess: async ({ token }) => {
      ecrireJeton(token)
      const rolesAdmin = ['RESPONSABLE', 'ADMINISTRATEUR', 'ADMIN']
      try {
        const reponse = await moi(token)
        if (desktop && rolesAdmin.includes(reponse.data.role)) {
          navigate('/admin', { replace: true })
          return
        }
      } catch {
        // profil indisponible : on retombe sur l’accueil
      }
      navigate('/app', { replace: true })
    },
    onError: (e) => {
      if (e instanceof ErreurApi && e.statut === 429) {
        setErreur('Trop de tentatives. Patientez une minute avant de réessayer.')
      } else if (e instanceof ErreurApi && e.statut === 422) {
        setErreur('Saisissez les 6 chiffres du code.')
      } else if (e instanceof ErreurApi && e.statut === 0) {
        setErreur(e.message)
      } else {
        setErreur('Code invalide ou expiré. Vérifiez-le, ou recommencez la connexion pour en recevoir un nouveau.')
      }
      setCode('')
    },
  })

  if (!email) return <Navigate to="/connexion" replace />

  function envoyer(valeur: string) {
    setErreur(null)
    mutation.mutate({ email: email as string, code: valeur })
  }

  function changer(valeur: string) {
    setCode(valeur)
    if (valeur.length === 6) envoyer(valeur)
  }

  function soumettre(e: FormEvent) {
    e.preventDefault()
    if (code.length === 6) envoyer(code)
    else setErreur('Saisissez les 6 chiffres du code.')
  }

  function renvoyer() {
    if (!motDePasse || attente > 0 || renvoi.isPending) return
    setErreur(null)
    renvoi.mutate({ email: email as string, mot_de_passe: motDePasse })
  }

  const mmss = `${String(Math.floor(attente / 60)).padStart(2, '0')}:${String(attente % 60).padStart(2, '0')}`

  return (
    <AuthLayout
      titre="Code reçu"
      sousTitre="Un code à 6 chiffres a été envoyé à votre adresse."
    >
      <div className="mx-auto flex w-full max-w-md flex-1 flex-col lg:justify-center lg:py-10">
        <div className="lg:hidden">
          <EnTete
            retour={{ vers: '/connexion', texte: 'Retour' }}
            titre="Code reçu"
            sousTitre="Un code à 6 chiffres a été envoyé à votre adresse."
          />
        </div>
      <form onSubmit={soumettre} noValidate className="flex flex-col gap-4 p-5">
        <ChampCode
          valeur={code}
          onChange={changer}
          erreur={Boolean(erreur)}
          disabled={mutation.isPending}
        />
        {erreur && (
          <Bandeau type="erreur" titre="Vérification impossible">
            {erreur}
          </Bandeau>
        )}
        <Bouton type="submit" chargement={mutation.isPending}>
          Valider
        </Bouton>
        {motDePasse && (
          <p className="text-center text-sm text-gris-500">
            {attente > 0 ? (
              <>Renvoyer le code dans {mmss}</>
            ) : (
              <button
                type="button"
                onClick={renvoyer}
                disabled={renvoi.isPending}
                className="font-semibold text-relais disabled:text-gris-500"
              >
                {renvoi.isPending ? 'Envoi en cours…' : 'Renvoyer le code'}
              </button>
            )}
          </p>
        )}
        <p className="text-center text-sm text-gris-500">
          Pas de code ?{' '}
          <Link to="/connexion" className="font-semibold text-relais">
            Recommencer la connexion
          </Link>
        </p>
        <Bandeau titre="Code simulé">
          Aucun SMS réel n’est envoyé dans cette démonstration.
        </Bandeau>
      </form>
      </div>
    </AuthLayout>
  )
}
