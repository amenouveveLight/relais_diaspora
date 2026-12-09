import type { ReactNode } from 'react'
import { Link } from 'react-router-dom'

type Props = {
  titre: string
  sousTitre?: string
  retour?: { vers: string; texte: string }
  logo?: ReactNode
}

export default function EnTete({ titre, sousTitre, retour, logo }: Props) {
  return (
    <header className="rounded-b-[28px] bg-linear-to-b from-[#0A1F5E] via-relais-nuit to-relais px-6 pb-6 pt-7 text-white">
      {retour ? (
        <Link
          to={retour.vers}
          className="mb-2 inline-flex min-h-11 items-center text-sm font-semibold text-[#DCE4FB]"
        >
          ← {retour.texte}
        </Link>
      ) : logo ? (
        <div className="mb-3">{logo}</div>
      ) : null}
      <h1 className="text-[26px] font-bold leading-tight">{titre}</h1>
      {sousTitre && <p className="mt-2 text-sm text-[#DCE4FB]">{sousTitre}</p>}
    </header>
  )
}