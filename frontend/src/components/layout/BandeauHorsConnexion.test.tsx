import { afterEach, describe, expect, it, vi } from 'vitest'
import { render, screen } from '@testing-library/react'
import BandeauHorsConnexion from './BandeauHorsConnexion'

afterEach(() => vi.restoreAllMocks())

describe('BandeauHorsConnexion', () => {
  it('est caché quand le réseau fonctionne', () => {
    vi.spyOn(window.navigator, 'onLine', 'get').mockReturnValue(true)
    render(<BandeauHorsConnexion />)
    expect(screen.queryByRole('status')).not.toBeInTheDocument()
  })

  it("s'affiche hors connexion", () => {
    vi.spyOn(window.navigator, 'onLine', 'get').mockReturnValue(false)
    render(<BandeauHorsConnexion />)
    expect(screen.getByRole('status')).toHaveTextContent(/hors connexion/i)
  })
})