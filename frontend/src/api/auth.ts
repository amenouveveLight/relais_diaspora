import { requete } from './client'

export type IdentifiantsConnexion = { email: string; mot_de_passe: string }

export function connexion(corps: IdentifiantsConnexion) {
  return requete<{ message?: string }>('/auth/login', { methode: 'POST', corps })
}