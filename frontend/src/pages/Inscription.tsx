import { useMutation } from '@tanstack/react-query'
import { useState, type FormEvent } from 'react'
import { Link } from 'react-router-dom'
import { inscription, type CorpsInscription, type RoleInscription, type TypeIntervenant } from '../api/inscription'
import { ErreurApi, messageChamp } from '../api/client'
import EnTete from '../components/layout/EnTete'
import AuthLayout from '../components/layout/AuthLayout'
import Bandeau from '../components/ui/Bandeau'
import Bouton from '../components/ui/Bouton'
import BoutonLien from '../components/ui/BoutonLien'
import Champ from '../components/ui/Champ'
import { cn } from '../lib/cn'

type Erreurs = Partial<Record<keyof CorpsInscription | 'mot_de_passe_confirmation', string>>

const ROLES: Array<{ valeur: RoleInscription; label: string; detail: string }> = [
  { valeur: 'CLIENT', label: 'Client', detail: 'Je confie des missions au pays' },
  { valeur: 'INTERVENANT', label: 'Intervenant', detail: 'J’effectue des missions sur place' },
]

const TYPES: Array<{ valeur: TypeIntervenant; label: string }> = [
  { valeur: 'LIVREUR', label: 'Livreur' },
  { valeur: 'PRESTATAIRE', label: 'Prestataire' },
  { valeur: 'GARDIEN', label: 'Gardien' },
]

function Selecteur<T extends string>({
  legend,
  options,
  valeur,
  onChoisir,
}: {
  legend: string
  options: Array<{ valeur: T; label: string; detail?: string }>
  valeur: T | ''
  onChoisir: (v: T) => void
}) {
  return (
    <fieldset className="flex flex-col gap-2">
      <legend className="text-sm font-semibold text-gris-700">{legend}</legend>
      <div className="grid grid-cols-2 gap-2" role="radiogroup" aria-label={legend}>
        {options.map((o) => {
          const actif = valeur === o.valeur
          return (
            <button
              key={o.valeur}
              type="button"
              role="radio"
              aria-checked={actif}
              onClick={() => onChoisir(o.valeur)}
              className={cn(
                'min-h-14 rounded-carte border-[1.5px] px-3 py-2 text-left transition-colors',
                actif
                  ? 'border-relais bg-relais-fond text-relais-nuit'
                  : 'border-gris-300 bg-white text-encre hover:border-relais',
              )}
            >
              <span className="block text-sm font-semibold">{o.label}</span>
              {o.detail && <span className="block text-xs text-gris-500">{o.detail}</span>}
            </button>
          )
        })}
      </div>
    </fieldset>
  )
}

export default function Inscription() {
  const [role, setRole] = useState<RoleInscription>('CLIENT')
  const [type, setType] = useState<TypeIntervenant | ''>('')
  const [nom, setNom] = useState('')
  const [pseudonyme, setPseudonyme] = useState('')
  const [email, setEmail] = useState('')
  const [telephone, setTelephone] = useState('')
  const [motDePasse, setMotDePasse] = useState('')
  const [confirmation, setConfirmation] = useState('')
  const [politique, setPolitique] = useState(false)
  const [erreurs, setErreurs] = useState<Erreurs>({})
  const [messageGlobal, setMessageGlobal] = useState<string | null>(null)
  const [inscrit, setInscrit] = useState(false)

  const mutation = useMutation({
    mutationFn: inscription,
    onSuccess: () => setInscrit(true),
    onError: (e) => {
      if (e instanceof ErreurApi && e.statut === 422) {
        setErreurs({
          nom: messageChamp(e, 'nom', ''),
          pseudonyme: messageChamp(e, 'pseudonyme', ''),
          email: messageChamp(e, 'email', ''),
          telephone: messageChamp(e, 'telephone', ''),
          mot_de_passe: messageChamp(e, 'mot_de_passe', ''),
          politique_acceptee: messageChamp(e, 'politique_acceptee', ''),
          type_intervenant: messageChamp(e, 'type_intervenant', ''),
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
    if (!nom.trim()) r.nom = 'Saisissez votre nom complet.'
    else if (nom.trim().length > 100) r.nom = 'Le nom est trop long (100 caractères max).'

    const pseudo = pseudonyme.trim()
    if (!pseudo) r.pseudonyme = 'Choisissez un pseudonyme.'
    else if (pseudo.length < 3 || pseudo.length > 40) r.pseudonyme = 'Le pseudonyme doit faire entre 3 et 40 caractères.'
    else if (!/^[A-Za-z0-9_]+$/.test(pseudo)) r.pseudonyme = 'Lettres, chiffres et _ uniquement.'
    else if (/\d{6,}/.test(pseudo)) r.pseudonyme = 'Le pseudonyme ne doit pas contenir 6 chiffres ou plus.'

    const mail = email.trim()
    if (!mail) r.email = 'Saisissez votre adresse e-mail.'
    else if (!/^\S+@\S+\.\S+$/.test(mail)) r.email = 'Cette adresse e-mail n’est pas valide.'

    const tel = telephone.trim()
    if (!tel) r.telephone = 'Saisissez votre numéro de téléphone.'
    else if (!/^\+?[0-9 ]{8,20}$/.test(tel)) r.telephone = 'Numéro invalide (ex. +228 90 12 34 56).'

    if (motDePasse.length < 10) r.mot_de_passe = '10 caractères minimum.'
    else if (!/[A-Za-z]/.test(motDePasse) || !/\d/.test(motDePasse)) r.mot_de_passe = 'Lettres et chiffres requis.'
    if (confirmation !== motDePasse) r.mot_de_passe_confirmation = 'Les deux mots de passe diffèrent.'

    if (role === 'INTERVENANT' && !type) r.type_intervenant = 'Choisissez votre métier.'
    if (!politique) r.politique_acceptee = 'Vous devez accepter la politique de confidentialité.'
    return r
  }

  function envoyer(e: FormEvent) {
    e.preventDefault()
    setMessageGlobal(null)
    const r = valider()
    setErreurs(r)
    if (Object.values(r).some(Boolean)) return

    const corps: CorpsInscription = {
      nom: nom.trim(),
      pseudonyme: pseudonyme.trim(),
      email: email.trim(),
      telephone: telephone.trim(),
      mot_de_passe: motDePasse,
      mot_de_passe_confirmation: confirmation,
      politique_acceptee: true,
      role,
      ...(role === 'INTERVENANT' && type ? { type_intervenant: type } : {}),
    }
    mutation.mutate(corps)
  }

  if (inscrit) {
    return (
      <AuthLayout titre="Compte créé" sousTitre="Votre compte est enregistré.">
        <div className="mx-auto flex w-full max-w-md flex-1 flex-col lg:justify-center lg:py-10">
          <div className="lg:hidden">
            <EnTete titre="Compte créé" sousTitre="Votre compte est enregistré." />
          </div>
          <div className="flex flex-col gap-4 p-5">
            <Bandeau type="succes" titre="Inscription réussie">
              Connectez-vous avec votre adresse e-mail et votre mot de passe pour recevoir votre code
              de vérification.
            </Bandeau>
            <BoutonLien to="/connexion">Se connecter</BoutonLien>
          </div>
        </div>
      </AuthLayout>
    )
  }

  return (
    <AuthLayout
      titre="Créer un compte"
      sousTitre="Rejoignez Relais Diaspora en quelques minutes."
    >
      <div className="mx-auto flex w-full max-w-md flex-1 flex-col lg:justify-center lg:py-10">
        <div className="lg:hidden">
          <EnTete
            retour={{ vers: '/connexion', texte: 'Connexion' }}
            titre="Créer un compte"
            sousTitre="Rejoignez Relais Diaspora en quelques minutes."
          />
        </div>
      <form onSubmit={envoyer} noValidate className="flex flex-col gap-5 p-5">
        <Selecteur legend="Je suis" options={ROLES} valeur={role} onChoisir={setRole} />
        {role === 'INTERVENANT' && (
          <Selecteur
            legend="Votre métier"
            options={TYPES.map((t) => ({ valeur: t.valeur, label: t.label }))}
            valeur={type}
            onChoisir={setType}
          />
        )}
        {erreurs.type_intervenant && (
          <p role="alert" className="text-xs text-erreur">
            {erreurs.type_intervenant}
          </p>
        )}

        <div className="flex flex-col gap-4">
          <Champ
            label="Nom complet"
            autoComplete="name"
            value={nom}
            onChange={(e) => setNom(e.target.value)}
            erreur={erreurs.nom}
          />
          <Champ
            label="Pseudonyme"
            aide="Visible par les autres membres. Lettres, chiffres et _ uniquement."
            autoComplete="nickname"
            value={pseudonyme}
            onChange={(e) => setPseudonyme(e.target.value)}
            erreur={erreurs.pseudonyme}
          />
          <Champ
            label="Adresse e-mail"
            type="email"
            autoComplete="email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            erreur={erreurs.email}
          />
          <Champ
            label="Téléphone"
            type="tel"
            autoComplete="tel"
            placeholder="+228 90 12 34 56"
            value={telephone}
            onChange={(e) => setTelephone(e.target.value)}
            erreur={erreurs.telephone}
          />
          <Champ
            label="Mot de passe"
            type="password"
            autoComplete="new-password"
            aide="10 caractères minimum, avec des lettres et des chiffres."
            value={motDePasse}
            onChange={(e) => setMotDePasse(e.target.value)}
            erreur={erreurs.mot_de_passe}
          />
          <Champ
            label="Confirmer le mot de passe"
            type="password"
            autoComplete="new-password"
            value={confirmation}
            onChange={(e) => setConfirmation(e.target.value)}
            erreur={erreurs.mot_de_passe_confirmation}
          />
        </div>

        <label className="flex items-start gap-3 text-sm text-gris-700">
          <input
            type="checkbox"
            checked={politique}
            onChange={(e) => setPolitique(e.target.checked)}
            aria-invalid={Boolean(erreurs.politique_acceptee)}
            className="mt-1 size-5 flex-none accent-relais"
          />
          <span>
            J’accepte la politique de confidentialité : mes coordonnées ne seront jamais visibles par
            les autres membres.
          </span>
        </label>
        {erreurs.politique_acceptee && (
          <p role="alert" className="text-xs text-erreur">
            {erreurs.politique_acceptee}
          </p>
        )}

        {messageGlobal && (
          <Bandeau type="erreur" titre="Inscription impossible">
            {messageGlobal}
          </Bandeau>
        )}
        <Bouton type="submit" chargement={mutation.isPending}>
          Créer mon compte
        </Bouton>
        <p className="text-center text-sm">
          Déjà inscrit ?{' '}
          <Link to="/connexion" className="font-semibold text-relais">
            Se connecter
          </Link>
        </p>
      </form>
      </div>
    </AuthLayout>
  )
}

