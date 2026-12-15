import { requete } from './client'

export type RoleInscription = 'CLIENT' | 'INTERVENANT'
export type TypeIntervenant = 'LIVREUR' | 'PRESTATAIRE' | 'GARDIEN'

export type CorpsInscription = {
  nom: string
  pseudonyme: string
  email: string
  telephone: string
  mot_de_passe: string
  mot_de_passe_confirmation: string
  politique_acceptee: boolean
  role: RoleInscription
  type_intervenant?: TypeIntervenant
}

export function inscription(corps: CorpsInscription) {
  return requete<{ data: Record<string, unknown> }>('/auth/register', {
    methode: 'POST',
    corps,
  })
}
