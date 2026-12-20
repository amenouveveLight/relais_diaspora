import type { ReactNode } from 'react'
import { Link } from 'react-router-dom'
import { useEstDesktop } from '../lib/useMediaQuery'
import Logo from './ui/Logo'

function PageAppareil({ titre, children }: { titre: string; children: ReactNode }) {
  return (
    <main className="flex min-h-dvh flex-col items-center justify-center gap-4 bg-fond px-6 text-center">
      <Logo taille={64} />
      <h1 className="text-2xl font-bold text-encre">{titre}</h1>
      <div className="max-w-md text-sm text-gris-500">{children}</div>
      <Link to="/" className="font-semibold text-relais">
        Retour à l’accueil
      </Link>
    </main>
  )
}

export function ExigeMobile({ children }: { children: ReactNode }) {
  const desktop = useEstDesktop()
  if (desktop) {
    return (
      <PageAppareil titre="Application mobile">
        <p>
          Relais Diaspora est optimisée pour une utilisation sur téléphone. Connectez-vous depuis
          votre mobile pour publier et suivre vos missions.
        </p>
      </PageAppareil>
    )
  }
  return <>{children}</>
}

export function ExigeDesktop({ children }: { children: ReactNode }) {
  const desktop = useEstDesktop()
  if (!desktop) {
    return (
      <PageAppareil titre="Espace web">
        <p>
          Le back-office responsable est disponible sur ordinateur. Connectez-vous depuis un
          navigateur sur grand écran.
        </p>
      </PageAppareil>
    )
  }
  return <>{children}</>
}
