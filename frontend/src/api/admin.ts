import { requete } from './client'

export type DecisionValidation = 'VALIDE' | 'REFUSE'

export type ResultatValidation = {
  id_profil: number
  statut_validation: DecisionValidation
  valide_le: string | null
}

export function deciderValidationIntervenant(
  jeton: string,
  profilId: number,
  decision: DecisionValidation,
) {
  return requete<ResultatValidation>(`/admin/intervenants/${profilId}/validation`, {
    methode: 'PATCH',
    corps: { decision },
    jeton,
  })
}

// Contrat supposé en attendant la route backend de liste :
// GET /admin/intervenants?statut=EN_ATTENTE -> { data: CompteAValider[] }
export type CompteAValider = {
  id_profil: number
  pseudonyme: string
  type_intervenant: string | null
  piece?: string | null
  created_at?: string | null
}

export function listerComptesAValider(jeton: string) {
  return requete<{ data: CompteAValider[] }>('/admin/intervenants?statut=EN_ATTENTE', { jeton })
}
