import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import GardeAdmin from '../app/web/GardeAdmin'
import { deciderValidationIntervenant, listerComptesAValider, type DecisionValidation } from '../api/admin'
import { ErreurApi } from '../api/client'
import { effacerJeton, lireJeton } from '../lib/session'
import Bandeau from '../components/ui/Bandeau'
import Bouton from '../components/ui/Bouton'
import { Navigate } from 'react-router-dom'

const LIBELLES_TYPES: Record<string, string> = {
  LIVREUR: 'Livreur',
  PRESTATAIRE: 'Prestataire',
  GARDIEN: 'Gardien',
}

const COLONNES = ['Pseudonyme', 'Rôle', 'Pièce', 'Reçu le', 'Statut', '']

export default function AdminComptes() {
  const jeton = lireJeton()
  const client = useQueryClient()

  const { data, error, isPending } = useQuery({
    queryKey: ['admin-comptes-a-valider'],
    queryFn: () => listerComptesAValider(jeton as string),
    retry: false,
    enabled: Boolean(jeton),
  })

  const decision = useMutation({
    mutationFn: ({ profilId, choix }: { profilId: number; choix: DecisionValidation }) =>
      deciderValidationIntervenant(jeton as string, profilId, choix),
    onSuccess: () => client.invalidateQueries({ queryKey: ['admin-comptes-a-valider'] }),
  })

  if (error instanceof ErreurApi && error.statut === 401) {
    effacerJeton()
    return <Navigate to="/connexion" replace />
  }

  const comptes = data?.data ?? []
  const listeIndisponible = error instanceof ErreurApi

  return (
    <GardeAdmin>
      <h1 className="text-[28px] font-bold text-encre">Comptes à valider</h1>

      <div className="mt-6 grid grid-cols-3 gap-4">
        {[
          { label: 'À valider', valeur: data ? String(comptes.length) : '—' },
          { label: 'Validés cette semaine', valeur: '—' },
          { label: 'Refusés', valeur: '—' },
        ].map((i) => (
          <section
            key={i.label}
            className="rounded-carte border border-gris-200 bg-white p-4"
          >
            <p className="text-sm text-gris-500">{i.label}</p>
            <p className="mt-1 text-[28px] font-bold text-encre">{i.valeur}</p>
          </section>
        ))}
      </div>

      {isPending && <p className="mt-6 text-gris-500">Chargement…</p>}
      {listeIndisponible && (
        <div className="mt-6">
          <Bandeau type="erreur" titre="Liste indisponible">
            {error instanceof ErreurApi && error.statut === 404
              ? 'La route de liste des comptes n’existe pas encore côté backend.'
              : error instanceof ErreurApi
                ? error.message
                : 'Une erreur est survenue.'}
          </Bandeau>
        </div>
      )}
      {decision.isError && decision.error instanceof ErreurApi && (
        <div className="mt-6">
          <Bandeau type="erreur" titre="Décision impossible">
            {decision.error.message}
          </Bandeau>
        </div>
      )}

      <section className="mt-6 overflow-hidden rounded-xl border border-gris-200 bg-white">
        <div className="overflow-x-auto">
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
              {comptes.map((c) => (
                <tr key={c.id_profil} className="border-b border-gris-200 last:border-0">
                  <td className="px-4 py-3 font-medium text-encre">{c.pseudonyme}</td>
                  <td className="px-4 py-3">{LIBELLES_TYPES[c.type_intervenant ?? ''] ?? 'Intervenant'}</td>
                  <td className="px-4 py-3 text-gris-500">{c.piece ?? '—'}</td>
                  <td className="px-4 py-3 text-gris-500">
                    {c.created_at ? new Date(c.created_at).toLocaleDateString('fr-FR') : '—'}
                  </td>
                  <td className="px-4 py-3">
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-alerte-fond px-2.5 py-1 text-xs font-semibold text-alerte">
                      <span className="h-1.5 w-1.5 rounded-full bg-alerte" />
                      À valider
                    </span>
                  </td>
                  <td className="px-4 py-3">
                    <div className="flex gap-2">
                      <Bouton
                        variante="secondaire"
                        chargement={decision.isPending && decision.variables?.choix === 'REFUSE'}
                        onClick={() => decision.mutate({ profilId: c.id_profil, choix: 'REFUSE' })}
                      >
                        Refuser
                      </Bouton>
                      <Bouton
                        chargement={decision.isPending && decision.variables?.choix === 'VALIDE'}
                        onClick={() => decision.mutate({ profilId: c.id_profil, choix: 'VALIDE' })}
                      >
                        Valider
                      </Bouton>
                    </div>
                  </td>
                </tr>
              ))}
              {!isPending && !listeIndisponible && comptes.length === 0 && (
                <tr>
                  <td colSpan={COLONNES.length} className="px-4 py-6 text-center text-gris-500">
                    Aucun compte en attente de validation.
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </section>
    </GardeAdmin>
  )
}
