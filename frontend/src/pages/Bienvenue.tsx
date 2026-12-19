import BoutonLien from '../components/ui/BoutonLien'
import Logo from '../components/ui/Logo'
import AuthLayout from '../components/layout/AuthLayout'

export default function Bienvenue() {
  return (
    <AuthLayout>
      <div className="mx-auto flex w-full max-w-md flex-1 flex-col items-center px-6 pb-8 pt-16 text-center lg:justify-center lg:py-16">
        <Logo taille={96} />
        <p className="mt-3 text-2xl font-bold text-relais-nuit">Relais Diaspora</p>

        <h1 className="mt-10 text-[28px] font-bold leading-tight">
          Vos missions au pays, suivies de bout en bout
        </h1>
        <p className="mt-3 text-base text-gris-500">
          Confiez, suivez et payez en confiance, sans jamais partager vos contacts.
        </p>

        <div className="mt-auto flex w-full flex-col gap-3 pt-10 lg:mt-12">
          <BoutonLien to="/inscription">Commencer</BoutonLien>
          <BoutonLien to="/connexion" variante="fantome">
            J’ai déjà un compte
          </BoutonLien>
          <p className="mt-2 text-xs text-gris-500">Paiements simulés · Données protégées</p>
        </div>
      </div>
    </AuthLayout>
  )
}
