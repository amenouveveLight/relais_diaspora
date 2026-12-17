const CLE = 'relais.jeton'
const CLE_PROFIL = 'relais.profil'

export function lireJeton(): string | null {
  try {
    return sessionStorage.getItem(CLE)
  } catch {
    return null
  }
}

export function ecrireJeton(jeton: string) {
  sessionStorage.setItem(CLE, jeton)
}

export function effacerJeton() {
  sessionStorage.removeItem(CLE)
  sessionStorage.removeItem(CLE_PROFIL)
}

export function lireProfil<T>(): T | null {
  try {
    const brut = sessionStorage.getItem(CLE_PROFIL)
    return brut ? (JSON.parse(brut) as T) : null
  } catch {
    return null
  }
}

export function ecrireProfil(profil: unknown) {
  try {
    sessionStorage.setItem(CLE_PROFIL, JSON.stringify(profil))
  } catch {
    // stockage plein ou indisponible : le cache profil est simplement absent
  }
}
