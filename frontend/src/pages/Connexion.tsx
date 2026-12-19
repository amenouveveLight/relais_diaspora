import { useMutation } from '@tanstack/react-query'
import { useState, type FormEvent } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { connexion } from '../api/auth'
import EnTete from '../components/layout/EnTete'
import AuthLayout from '../components/layout/AuthLayout'
import Bandeau from '../components/ui/Bandeau'
import Bouton from '../components/ui/Bouton'
import Champ from '../components/ui/Champ'
import Logo from '../components/ui/Logo'
import { ErreurApi, messageChamp } from  '../api/client'

type Erreurs = { email?: string; mot_de_passe?: string }

export default function Connexion() {
  const navigate = useNavigate()
  const [email, setEmail] = useState('')
  const [motDePasse, setMotDePasse] = useState('')
  const [erreurs, setErreurs] = useState<Erreurs>({})
  const [messageGlobal, setMessageGlobal] = useState<string | null>(null)

  const mutation = useMutation({
    mutationFn: connexion,
    onSuccess: () =>
      navigate('/otp', { state: { email: email.trim(), motDePasse } }),
    onError: (e) => {
      if (e instanceof ErreurApi && e.statut === 422) {
       setErreurs({
        email: messageChamp(e, 'email', 'Vérifiez votre adresse e-mail.'),
        mot_de_passe: messageChamp(e, 'mot_de_passe', 'Vérifiez votre mot de passe.'),
})
      } else if (e instanceof ErreurApi && e.statut === 429) {
        setMessageGlobal('Trop de tentatives. Réessayez dans quelques minutes.')
      } else {
        setMessageGlobal(e instanceof ErreurApi ? e.message : 'Une erreur est survenue.')
      }
    },
  })

  function valider(): Erreurs {
    const r: Erreurs = {}
    if (!email.trim()) r.email = 'Saisissez votre adresse e-mail.'
    else if (!/^\S+@\S+\.\S+$/.test(email.trim())) r.email = 'Cette adresse e-mail n’est pas valide.'
    if (!motDePasse) r.mot_de_passe = 'Saisissez votre mot de passe.'
    return r
  }

  function envoyer(e: FormEvent) {
    e.preventDefault()
    setMessageGlobal(null)
    const r = valider()
    setErreurs(r)
    if (Object.keys(r).length > 0) return
    mutation.mutate({ email: email.trim(), mot_de_passe: motDePasse })
  }

  return (
    <AuthLayout titre="Bon retour" sousTitre="Connectez-vous pour suivre vos demandes.">
      <div className="mx-auto flex w-full max-w-md flex-1 flex-col lg:justify-center lg:py-10">
        <div className="lg:hidden">
          <EnTete
            logo={<Logo taille={36} />}
            titre="Bon retour"
            sousTitre="Connectez-vous pour suivre vos demandes."
          />
        </div>
      <form onSubmit={envoyer} noValidate className="flex flex-col gap-4 p-5">
        <Champ
          label="Adresse e-mail"
          type="email"
          autoComplete="email"
          placeholder="nom@exemple.com"
          value={email}
          onChange={(e) => setEmail(e.target.value)}
          erreur={erreurs.email}
        />
        <Champ
          label="Mot de passe"
          type="password"
          autoComplete="current-password"
          value={motDePasse}
          onChange={(e) => setMotDePasse(e.target.value)}
          erreur={erreurs.mot_de_passe}
        />
        {messageGlobal && (
          <Bandeau type="erreur" titre="Connexion impossible">
            {messageGlobal}
          </Bandeau>
        )}
        <Bouton type="submit" chargement={mutation.isPending}>
          Se connecter
        </Bouton>
        <p className="text-center text-xs text-gris-500">
          Un code à 6 chiffres est envoyé si vos identifiants sont corrects.
        </p>
        <Bandeau titre="Vos coordonnées restent privées">
          Personne ne verra votre e-mail ni votre numéro.
        </Bandeau>
        <p className="text-center text-sm">
          Pas encore de compte ?{' '}
          <Link to="/inscription" className="font-semibold text-relais">
            Créer un compte
          </Link>
        </p>
      </form>
      </div>
    </AuthLayout>
  )
}