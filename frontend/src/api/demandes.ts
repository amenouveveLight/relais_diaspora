import { requete } from './client'

export type TypeDemande = 'COURSE' | 'SERVICE' | 'MAISON' | 'CONSTRUCTION'
export type StatutDemande = 'PUBLIEE' | 'ATTRIBUEE' | 'ANNULEE'
export type StatutOffre = 'EN_ATTENTE' | 'RETENUE' | 'REFUSEE' | 'RETIREE'

export type LigneCourse = {
  libelle: string
  quantite: number
  prix_max: number | null
}

export type Demande = {
  id_demande: number
  type: TypeDemande
  titre: string
  description: string
  lieu: string
  budget_max: number | null
  delai_souhaite: string | null
  details: Record<string, unknown> | null
  statut: StatutDemande
  date_creation: string
  lignes?: LigneCourse[]
  adresse_precise?: string | null
}

export type Offre = {
  id_offre: number
  demande_id: number
  intervenant_id: number
  proposition: string
  montant: number
  delai_jours: number
  statut: StatutOffre
  date_creation: string
}

export type CorpsDemande = {
  type: TypeDemande
  titre: string
  description: string
  lieu: string
  budget_max?: number | null
  delai_souhaite?: string | null
  details?: Record<string, unknown> | null
  adresse_precise?: string | null
  lignes?: LigneCourse[]
}

export type MetaDemandes = {
  current_page: number
  from: number | null
  last_page: number
  per_page: number
  to: number | null
  total: number
  path: string
}

export type PageDemandes = {
  data: Demande[]
  links: {
    first: string | null
    last: string | null
    prev: string | null
    next: string | null
  }
  meta: MetaDemandes
}

export function listerDemandes(jeton: string, type?: TypeDemande, page?: number) {
  const parametres = new URLSearchParams()
  if (type) parametres.set('type', type)
  if (page && page > 1) parametres.set('page', String(page))
  const requete_type = parametres.size ? `?${parametres}` : ''
  return requete<PageDemandes>(`/demandes${requete_type}`, { jeton })
}

export function publierDemande(jeton: string, corps: CorpsDemande) {
  return requete<{ data: Demande }>('/demandes', { methode: 'POST', corps, jeton })
}

export function voirDemande(jeton: string, id: number) {
  return requete<{ data: Demande }>(`/demandes/${id}`, { jeton })
}

export function listerOffres(jeton: string, demandeId: number) {
  return requete<{ data: Offre[] }>(`/demandes/${demandeId}/offres`, { jeton })
}

export function accepterOffre(jeton: string, offreId: number) {
  return requete<{ data: Offre }>(`/offres/${offreId}/accepter`, { methode: 'POST', jeton })
}

export type CorpsOffre = {
  proposition: string
  montant: number
  delai_jours: number
}

export function deposerOffre(jeton: string, demandeId: number, corps: CorpsOffre) {
  return requete<{ data: Offre }>(`/demandes/${demandeId}/offres`, { methode: 'POST', corps, jeton })
}
