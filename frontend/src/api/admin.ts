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
