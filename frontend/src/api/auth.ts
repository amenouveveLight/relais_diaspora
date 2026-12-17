import { requete } from './client'
import { ecrireProfil } from '../lib/session'

export type IdentifiantsConnexion = { email: string; mot_de_passe: string }

export function connexion(corps: IdentifiantsConnexion) {
  return requete<{ message?: string }>('/auth/login', { methode: 'POST', corps })
}
export type Utilisateur = {
  id: number
  nom: string
  pseudonyme: string
  email: string
  telephone: string
  role: string
  statut: string
  validation_intervenant: string | null
}

export function verifierOtp(corps: { email: string; code: string }) {
  return requete<{ token: string }>('/auth/otp/verify', { methode: 'POST', corps })
}

export async function moi(jeton: string) {
  const reponse = await requete<{ data: Utilisateur }>('/auth/me', { jeton })
  ecrireProfil(reponse.data)
  return reponse
}
export function deconnexion(jeton: string) {
  return requete<unknown>('/auth/logout', { methode: 'POST', jeton })
}