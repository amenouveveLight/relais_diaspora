import EnTete from '../components/layout/EnTete'
import Bandeau from '../components/ui/Bandeau'
import Bouton from '../components/ui/Bouton'
import Champ from '../components/ui/Champ'

export default function Composants() {
  return (
    <div className="mx-auto max-w-md pb-10">
      <EnTete titre="Composants" sousTitre="Page de vérification, absente de la production." />
      <div className="flex flex-col gap-4 p-5">
        <Bouton>Continuer</Bouton>
        <Bouton variante="secondaire">Continuer</Bouton>
        <Bouton variante="fantome">Continuer</Bouton>
        <Bouton variante="danger">Annuler</Bouton>
        <Bouton disabled>Désactivé</Bouton>
        <Bouton chargement>Chargement</Bouton>
        <Champ label="Adresse e-mail" placeholder="nom@exemple.com" aide="Jamais montrée aux autres." />
        <Champ label="Mot de passe" type="password" erreur="10 caractères minimum." />
        <Bandeau titre="Contact masqué">Les numéros et e-mails ne sont pas autorisés.</Bandeau>
        <Bandeau type="succes" titre="Paiement terminé">Réception confirmée.</Bandeau>
        <Bandeau type="erreur" titre="Action impossible">Vérifiez votre connexion.</Bandeau>
      </div>
    </div>
  )
}