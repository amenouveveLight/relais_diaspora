import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { render, screen } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { RouterProvider, createMemoryRouter } from 'react-router-dom'
import Demandes from './Demandes'
import type { Demande } from '../api/demandes'
import { lireDemandesEnCache, useEnLigne } from '../lib/horsLigne'

vi.mock('../lib/horsLigne', () => ({
  lireDemandesEnCache: vi.fn(() => Promise.resolve([])),
  mettreDemandesEnCache: vi.fn(() => Promise.resolve()),
  lireDemandeEnCache: vi.fn(() => Promise.resolve(undefined)),
  mettreDemandeEnCache: vi.fn(() => Promise.resolve()),
  useEnLigne: vi.fn(() => true),
}))

const demande: Demande = {
  id_demande: 7,
  type: 'COURSE',
  titre: 'Courses de la semaine',
  description: 'Pour ma mère',
  lieu: 'Lomé',
  budget_max: 15000,
  delai_souhaite: null,
  details: null,
  statut: 'PUBLIEE',
  date_creation: '2026-12-10T10:00:00+00:00',
}

const profil = { data: { id: 1, pseudonyme: 'client_demo', role: 'CLIENT' } }

function reponse(corps: unknown, statut = 200) {
  return new Response(JSON.stringify(corps), {
    status: statut,
    headers: { 'Content-Type': 'application/json' },
  })
}

function monter() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  const router = createMemoryRouter([{ path: '/app/demandes', element: <Demandes /> }], {
    initialEntries: ['/app/demandes'],
  })
  render(
    <QueryClientProvider client={client}>
      <RouterProvider router={router} />
    </QueryClientProvider>,
  )
}

beforeEach(() => {
  sessionStorage.setItem('relais.jeton', 'jeton-test')
  vi.mocked(lireDemandesEnCache).mockResolvedValue([])
  vi.mocked(useEnLigne).mockReturnValue(true)
})
afterEach(() => {
  vi.unstubAllGlobals()
  sessionStorage.clear()
})

describe('Demandes hors connexion', () => {
  it('affiche les missions du cache local quand le serveur est injoignable', async () => {
    vi.mocked(lireDemandesEnCache).mockResolvedValue([demande])
    vi.stubGlobal(
      'fetch',
      vi.fn<typeof fetch>((url) =>
        String(url).includes('/auth/me')
          ? Promise.resolve(reponse(profil))
          : Promise.reject(new TypeError('fetch failed')),
      ),
    )
    monter()

    expect(await screen.findByText('Mode hors connexion')).toBeInTheDocument()
    expect(await screen.findByText('Courses de la semaine')).toBeInTheDocument()
  })

  it('propose de se connecter si le cache est vide', async () => {
    vi.stubGlobal('fetch', vi.fn<typeof fetch>(() => Promise.reject(new TypeError('fetch failed'))))
    monter()

    expect(await screen.findByText('Aucune mission enregistrée')).toBeInTheDocument()
  })

  it('affiche le bandeau hors connexion dans la navigation', async () => {
    vi.mocked(useEnLigne).mockReturnValue(false)
    vi.stubGlobal(
      'fetch',
      vi.fn<typeof fetch>(() => Promise.resolve(reponse({ data: [demande] }))),
    )
    monter()

    expect(
      await screen.findByText('Hors connexion — les données affichées peuvent être obsolètes.'),
    ).toBeInTheDocument()
  })
})
