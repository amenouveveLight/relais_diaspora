import GardeAdmin from '../app/web/GardeAdmin'

const INDICATEURS = [
  { label: 'Alertes à traiter', valeur: '—', detail: 'Module alertes à venir' },
  { label: 'Paiements séquestrés', valeur: '—', detail: 'Module paiement à venir' },
  { label: 'Litiges ouverts', valeur: '—', detail: 'Module litiges à venir' },
  { label: 'Comptes à valider', valeur: '—', detail: 'Réponse sous 24 h' },
]

const COLONNES = ['Réf.', 'Type', 'Utilisateur', 'Montant', 'Statut']

export default function AdminTableauBord() {
  return (
    <GardeAdmin>
      <h1 className="text-[28px] font-bold text-encre">Tableau de bord</h1>

      <div className="mt-6 grid grid-cols-2 gap-4 xl:grid-cols-4">
        {INDICATEURS.map((i) => (
          <section
            key={i.label}
            className="rounded-carte border border-gris-200 bg-white p-4"
          >
            <p className="text-sm text-gris-500">{i.label}</p>
            <p className="mt-1 text-[28px] font-bold text-encre">{i.valeur}</p>
            <p className="text-xs font-semibold text-alerte">{i.detail}</p>
          </section>
        ))}
      </div>

      <section className="mt-8">
        <h2 className="text-lg font-semibold text-encre">À traiter en priorité</h2>
        <div className="mt-4 overflow-hidden rounded-xl border border-gris-200 bg-white">
          <table className="w-full text-left text-sm">
            <thead>
              <tr className="border-b border-gris-200 bg-fond">
                {COLONNES.map((c) => (
                  <th key={c} className="px-4 py-2.5 text-xs font-semibold text-gris-500">
                    {c}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              <tr>
                <td colSpan={COLONNES.length} className="px-4 py-6 text-center text-gris-500">
                  Aucun élément à traiter pour le moment.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <section className="mt-8">
        <h2 className="text-lg font-semibold text-encre">Activité récente</h2>
        <p className="mt-4 rounded-xl bg-alerte-fond p-4 text-sm text-alerte">
          L’activité récente s’affichera ici dès que les modules alertes, paiements et litiges
          seront livrés côté backend.
        </p>
      </section>
    </GardeAdmin>
  )
}
