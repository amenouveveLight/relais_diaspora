import { useMutation } from '@tanstack/react-query'
import { useState, type FormEvent } from 'react'
import { Navigate, useNavigate } from 'react-router-dom'
import { publierDemande, type CorpsDemande, type TypeDemande } from '../api/demandes'
import { ErreurApi, messageChamp } from '../api/client'
import { effacerJeton, lireJeton } from '../lib/session'
import NavBas from '../components/layout/NavBas'
import EnTete from '../components/layout/EnTete'
import Bandeau from '../components/ui/Bandeau'
import Bouton from '../components/ui/Bouton'
import Champ from '../components/ui/Champ'
import Selecteur from '../components/ui/Selecteur'
import ZoneTexte from '../components/ui/ZoneTexte'

type Erreurs = Record<string, string | undefined>

type LigneForm = { libelle: string; quantite: string; prix_max: string }

const TYPES_DEMANDE: Array<{ valeur: TypeDemande; label: string; detail: string }> = [
  { valeur: 'COURSE', label: 'Course', detail: 'Articles et budget plafond' },
  { valeur: 'SERVICE', label: 'Service', detail: 'Prestation sur place' },
  { valeur: 'MAISON', label: 'Maison vide', detail: 'Garde et entretien' },
  { valeur: 'CONSTRUCTION', label: 'Chantier', detail: 'Suivi de travaux' },
]

const DETAILS_PAR_TYPE: Partial<
  Record<TypeDemande, { cle: string; label: string; placeholder: string }>
> = {
  SERVICE: {
    cle: 'rendez_vous',
    label: 'Rendez-vous souhaité',
    placeholder: 'Ex. Mardi à 14 h, me joindre avant',
  },
  MAISON: {
    cle: 'periode',
    label: 'Période de garde',
    placeholder: 'Ex. Du 1er au 15 janvier',
  },
  CONSTRUCTION: {
    cle: 'description_chantier',
    label: 'Description du chantier',
    placeholder: 'Ex. Construction d’une villa R+1, gros œuvre',
  },
}

const AUJOURD_HUI = new Date().toISOString().slice(0, 10)

export default function DemandeNouvelle() {
  const navigate = useNavigate()
  const jeton = lireJeton()

  const [type, setType] = useState<TypeDemande | ''>('')
  const [titre, setTitre] = useState('')
  const [description, setDescription] = useState('')
  const [lieu, setLieu] = useState('')
  const [budget, setBudget] = useState('')
  const [delai, setDelai] = useState('')
  const [adresse, setAdresse] = useState('')
  const [precisions, setPrecisions] = useState('')
  const [detailSpecifique, setDetailSpecifique] = useState('')
  const [lignes, setLignes] = useState<LigneForm[]>([{ libelle: '', quantite: '1', prix_max: '' }])
  const [erreurs, setErreurs] = useState<Erreurs>({})
  const [messageGlobal, setMessageGlobal] = useState<string | null>(null)

  const mutation = useMutation({
    mutationFn: (corps: CorpsDemande) => publierDemande(jeton as string, corps),
    onSuccess: (reponse) => navigate(`/app/demandes/${reponse.data.id_demande}`, { replace: true }),
    onError: (e) => {
      if (e instanceof ErreurApi && e.statut === 422) {
        const champs = ['type', 'titre', 'description', 'lieu', 'budget_max', 'delai_souhaite', 'adresse_precise']
        const r: Erreurs = {}
        for (const c of champs) {
          const m = messageChamp(e, c, '')
          if (m) r[c] = m
        }
        const erreurLigne = Object.keys(e.erreurs).find((k) => k.startsWith('lignes'))
        if (erreurLigne) r.lignes = e.erreurs[erreurLigne]?.[0]
        setErreurs(r)
      } else if (e instanceof ErreurApi && e.statut === 401) {
        effacerJeton()
        navigate('/connexion', { replace: true })
      } else if (e instanceof ErreurApi && e.statut === 403) {
        setMessageGlobal('Votre compte ne peut pas publier de demande.')
      } else {
        setMessageGlobal(e instanceof ErreurApi ? e.message : 'Une erreur est survenue.')
      }
    },
  })

  function entier(texte: string): number | null {
    if (!texte.trim()) return null
    const n = Number(texte)
    return Number.isInteger(n) ? n : null
  }

  function valider(): Erreurs {
    const r: Erreurs = {}
    if (!type) r.type = 'Choisissez le type de mission.'
    if (!titre.trim()) r.titre = 'Donnez un titre à votre demande.'
    else if (titre.trim().length > 150) r.titre = 'Le titre est trop long (150 caractères max).'
    if (!description.trim()) r.description = 'Décrivez la mission.'
    if (!lieu.trim()) r.lieu = 'Indiquez le lieu de la mission.'
    else if (lieu.trim().length > 255) r.lieu = 'Le lieu est trop long (255 caractères max).'

    if (type === 'COURSE') {
      const b = entier(budget)
      if (b === null || b < 1) r.budget_max = 'Budget plafond requis (montant entier en FCFA).'
      const remplies = lignes.filter((l) => l.libelle.trim() || l.quantite.trim())
      if (remplies.length === 0) r.lignes = 'Ajoutez au moins un article.'
      else {
        for (const [i, l] of remplies.entries()) {
          if (!l.libelle.trim()) r[`lignes.${i}.libelle`] = 'Nom de l’article requis.'
          const q = entier(l.quantite)
          if (q === null || q < 1) r[`lignes.${i}.quantite`] = 'Quantité entière ≥ 1 requise.'
          if (l.prix_max.trim() && (entier(l.prix_max) ?? 0) < 1) r[`lignes.${i}.prix_max`] = 'Prix max ≥ 1 ou vide.'
        }
      }
    } else if (budget.trim() && (entier(budget) ?? 0) < 1) {
      r.budget_max = 'Montant entier ≥ 1 ou laissez vide.'
    }

    if (delai && delai < AUJOURD_HUI) r.delai_souhaite = 'La date doit être aujourd’hui ou plus tard.'
    return r
  }

  function envoyer(e: FormEvent) {
    e.preventDefault()
    setMessageGlobal(null)
    const r = valider()
    setErreurs(r)
    if (Object.values(r).some(Boolean)) return

    const details: Record<string, string> = {}
    if (precisions.trim()) details.precision = precisions.trim()
    if (specifique && detailSpecifique.trim()) details[specifique.cle] = detailSpecifique.trim()

    const corps: CorpsDemande = {
      type: type as TypeDemande,
      titre: titre.trim(),
      description: description.trim(),
      lieu: lieu.trim(),
      ...(entier(budget) ? { budget_max: entier(budget) } : {}),
      ...(delai ? { delai_souhaite: delai } : {}),
      ...(adresse.trim() ? { adresse_precise: adresse.trim() } : {}),
      ...(Object.keys(details).length ? { details } : {}),
      ...(type === 'COURSE'
        ? {
            lignes: lignes
              .filter((l) => l.libelle.trim())
              .map((l) => ({
                libelle: l.libelle.trim(),
                quantite: entier(l.quantite) ?? 1,
                prix_max: entier(l.prix_max),
              })),
          }
        : {}),
    }
    mutation.mutate(corps)
  }

  function majLigne(i: number, champ: keyof LigneForm, valeur: string) {
    setLignes((ls) => ls.map((l, j) => (j === i ? { ...l, [champ]: valeur } : l)))
  }

  if (!jeton) return <Navigate to="/connexion" replace />

  const estCourse = type === 'COURSE'
  const specifique = type ? DETAILS_PAR_TYPE[type] : undefined

  return (
    <main className="mx-auto max-w-md pb-24 lg:max-w-5xl">
      <EnTete
        retour={{ vers: '/app/demandes', texte: 'Demandes' }}
        titre="Nouvelle demande"
        sousTitre="Décrivez la mission en moins de 3 minutes."
      />
      <form onSubmit={envoyer} noValidate className="flex flex-col gap-5 p-5">
        <Selecteur legend="Type de mission" options={TYPES_DEMANDE} valeur={type} onChoisir={setType} />
        {erreurs.type && (
          <p role="alert" className="text-xs text-erreur">{erreurs.type}</p>
        )}

        <div className="flex flex-col gap-4">
          <Champ
            label="Titre"
            placeholder="Ex. Courses de la semaine pour maman"
            value={titre}
            onChange={(e) => setTitre(e.target.value)}
            erreur={erreurs.titre}
          />
          <ZoneTexte
            label="Description"
            placeholder="Précisez le contexte, les contraintes, les horaires…"
            value={description}
            onChange={(e) => setDescription(e.target.value)}
            erreur={erreurs.description}
          />
          <Champ
            label="Lieu"
            placeholder="Ex. Lomé, quartier Tokoin"
            value={lieu}
            onChange={(e) => setLieu(e.target.value)}
            erreur={erreurs.lieu}
          />
          <div className="grid grid-cols-2 gap-3">
            <Champ
              label={estCourse ? 'Budget plafond (FCFA)' : 'Budget indicatif (FCFA)'}
              type="number"
              inputMode="numeric"
              min={1}
              placeholder="Ex. 15000"
              value={budget}
              onChange={(e) => setBudget(e.target.value)}
              erreur={erreurs.budget_max}
              aide={estCourse ? 'Obligatoire pour une course.' : 'Optionnel.'}
            />
            <Champ
              label="Délai souhaité"
              type="date"
              min={AUJOURD_HUI}
              value={delai}
              onChange={(e) => setDelai(e.target.value)}
              erreur={erreurs.delai_souhaite}
            />
          </div>
          <Champ
            label="Adresse précise (optionnel)"
            placeholder="Ex. Rue 12, porte bleue"
            value={adresse}
            onChange={(e) => setAdresse(e.target.value)}
            erreur={erreurs.adresse_precise}
            aide="Visible uniquement par l’intervenant retenu."
          />
          <ZoneTexte
            label="Précisions (optionnel)"
            placeholder="Toute information utile aux intervenants."
            value={precisions}
            onChange={(e) => setPrecisions(e.target.value)}
          />
          {specifique && (
            <ZoneTexte
              label={specifique.label}
              placeholder={specifique.placeholder}
              value={detailSpecifique}
              onChange={(e) => setDetailSpecifique(e.target.value)}
            />
          )}
        </div>

        {estCourse && (
          <fieldset className="flex flex-col gap-3">
            <legend className="text-sm font-semibold text-gris-700">Articles à acheter</legend>
            {lignes.map((l, i) => (
              <div key={i} className="flex flex-col gap-2 rounded-carte border-[1.5px] border-gris-200 bg-white p-3">
                <Champ
                  label={`Article ${i + 1}`}
                  placeholder="Ex. Riz 5 kg"
                  value={l.libelle}
                  onChange={(e) => majLigne(i, 'libelle', e.target.value)}
                  erreur={erreurs[`lignes.${i}.libelle`]}
                />
                <div className="grid grid-cols-2 gap-2">
                  <Champ
                    label="Quantité"
                    type="number"
                    inputMode="numeric"
                    min={1}
                    value={l.quantite}
                    onChange={(e) => majLigne(i, 'quantite', e.target.value)}
                    erreur={erreurs[`lignes.${i}.quantite`]}
                  />
                  <Champ
                    label="Prix max (FCFA)"
                    type="number"
                    inputMode="numeric"
                    min={1}
                    placeholder="Optionnel"
                    value={l.prix_max}
                    onChange={(e) => majLigne(i, 'prix_max', e.target.value)}
                    erreur={erreurs[`lignes.${i}.prix_max`]}
                  />
                </div>
                {lignes.length > 1 && (
                  <Bouton
                    type="button"
                    variante="fantome"
                    onClick={() => setLignes((ls) => ls.filter((_, j) => j !== i))}
                  >
                    Retirer cet article
                  </Bouton>
                )}
              </div>
            ))}
            {erreurs.lignes && (
              <p role="alert" className="text-xs text-erreur">{erreurs.lignes}</p>
            )}
            <Bouton
              type="button"
              variante="secondaire"
              onClick={() => setLignes((ls) => [...ls, { libelle: '', quantite: '1', prix_max: '' }])}
            >
              Ajouter un article
            </Bouton>
          </fieldset>
        )}

        {messageGlobal && (
          <Bandeau type="erreur" titre="Publication impossible">
            {messageGlobal}
          </Bandeau>
        )}
        <Bouton type="submit" chargement={mutation.isPending}>
          Publier la demande
        </Bouton>
      </form>
      <NavBas />
    </main>
  )
}
