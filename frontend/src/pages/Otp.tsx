import { useMutation } from '@tanstack/react-query'
import { useState, type FormEvent } from 'react'
import { Link, Navigate, useLocation, useNavigate } from 'react-router-dom'
import { verifierOtp } from '../api/auth'
import { ErreurApi } from '../api/client'
import EnTete from '../components/layout/EnTete'
import AuthLayout from '../components/layout/AuthLayout'
import Bandeau from '../components/ui/Bandeau'
import Bouton from '../components/ui/Bouton'
import ChampCode from '../components/ui/ChampCode'
import { ecrireJeton } from '../lib/session'

export default function Otp() {
  const { state } = useLocation()
  const navigate = useNavigate()
  const email: string | undefined = state?.email
  const [code, setCode] = useState('')
  const [erreur, setErreur] = useState<string | null>(null)

  const mutation = useMutation({
    mutationFn: verifierOtp,
    onSuccess: ({ token }) => {
      ecrireJeton(token)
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

  return (
    <AuthLayout titre="Code reçu" sousTitre="Saisissez le code à 6 chiffres.">
      <div className="mx-auto flex w-full max-w-md flex-1 flex-col lg:justify-center lg:py-10">
        <div className="lg:hidden">
          <EnTete
            retour={{ vers: '/connexion', texte: 'Retour' }}
            titre="Code reçu"
            sousTitre="Saisissez le code à 6 chiffres."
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
        <p className="text-center text-sm text-gris-500">
          Pas de code ?{' '}
          <Link to="/connexion" className="font-semibold text-relais">
            Recommencer la connexion
          </Link>
        </p>
        <Bandeau titre="Code simulé">
          Dans cette démonstration, aucun SMS réel n’est envoyé.
        </Bandeau>
      </form>
      </div>
    </AuthLayout>
  )
}