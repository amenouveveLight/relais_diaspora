const BASE = import.meta.env.VITE_API_URL ?? '/api/v1'

export class ErreurApi extends Error {
  statut: number
  erreurs: Record<string, string[]>

  constructor(statut: number, message: string, erreurs: Record<string, string[]> = {}) {
    super(message)
    this.statut = statut
    this.erreurs = erreurs
  }
}

type Options = { methode?: string; corps?: unknown; jeton?: string }

export async function requete<T>(chemin: string, options: Options = {}): Promise<T> {
  let reponse: Response
  try {
    reponse = await fetch(`${BASE}${chemin}`, {
      method: options.methode ?? 'GET',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        ...(options.jeton ? { Authorization: `Bearer ${options.jeton}` } : {}),
      },
      body: options.corps ? JSON.stringify(options.corps) : undefined,
    })
  } catch {
    throw new ErreurApi(0, 'Impossible de joindre le serveur. Vérifiez votre connexion.')
  }

  const donnees = reponse.status === 204 ? null : await reponse.json().catch(() => null)
  if (!reponse.ok) {
    throw new ErreurApi(
      reponse.status,
      donnees?.message ?? 'Une erreur est survenue.',
      donnees?.errors ?? {},
    )
  }
  return donnees as T
}
export function messageChamp(e: ErreurApi, champ: string, defaut: string) {
  const m = e.erreurs[champ]?.[0]
  return m && !m.startsWith('validation.') ? m : defaut
}