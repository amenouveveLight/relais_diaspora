import { useEnLigne } from '../../lib/useEnLigne'

export default function BandeauHorsConnexion() {
  const enLigne = useEnLigne()
  if (enLigne) return null
  return (
    <div role="status" className="bg-gris-700 px-5 py-3 text-sm text-white">
      <strong className="block font-semibold">Hors connexion</strong>
      Vos missions restent consultables.
    </div>
  )
}