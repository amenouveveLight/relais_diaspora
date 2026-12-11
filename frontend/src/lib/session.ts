const CLE = 'relais.jeton'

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
}