import BoutonLien from '../components/ui/BoutonLien'
import Logo from '../components/ui/Logo'

export default function Bienvenue() {
  return (
    <main className="mx-auto flex min-h-dvh max-w-md flex-col items-center px-6 pb-8 pt-16 text-center">
      <Logo taille={96} />
      <p className="mt-3 text-2xl font-bold text-relais-nuit">Relais Diaspora</p>

      <h1 className="mt-10 text-[28px] font-bold leading-tight">
        Vos missions au pays, suivies de bout en bout
      </h1>
      <p className="mt-3 text-base text-gris-500">
        Confiez, suivez et payez en confiance, sans jamais partager vos contacts.
      </p>

      <div className="mt-auto flex w-full flex-col gap-3 pt-10">
        <BoutonLien to="/inscription">Commencer</BoutonLien>
        <BoutonLien to="/connexion" variante="fantome">
          J’ai déjà un compte
        </BoutonLien>
        <p className="mt-2 text-xs text-gris-500">Paiements simulés · Données protégées</p>
      </div>
    </main>
  )
}