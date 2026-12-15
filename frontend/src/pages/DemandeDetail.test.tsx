import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { RouterProvider, createMemoryRouter } from 'react-router-dom'
import DemandeDetail from './DemandeDetail'

const demande = {
  id_demande: 7,
  type: 'MAISON',
  titre: 'Veille sur la maison familiale',
  description: 'Passer deux fois par semaine.',
  lieu: 'Lomé',
  budget_max: null,
  delai_souhaite: null,
  details: null,
  statut: 'PUBLIEE',
  date_creation: '2026-12-10T10:00:00+00:00',
  adresse_precise: 'Rue 12, porte bleue',
}

const offre = {
  id_offre: 9,
  demande_id: 7,
  intervenant_id: 3,
  proposition: 'Je passe le lundi et le jeudi.',
  montant: 12000,
  delai_jours: 30,
  statut: 'EN_ATTENTE',
  date_creation: '2026-12-10T12:00:00+00:00',
}

function reponse(corps: unknown, statut = 200) {
  return new Response(JSON.stringify(corps), {
    status: statut,
    headers: { 'Content-Type': 'application/json' },
  })
}

function api(url: string) {
  if (url.includes('/offres/') && url.endsWith('/accepter')) {
    return Promise.resolve(reponse({ data: { ...offre, statut: 'RETENUE' } }))
  }
  if (url.includes('/offres')) return Promise.resolve(reponse({ data: [offre] }))
  return Promise.resolve(reponse({ data: demande }))
}

function monter() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  const router = createMemoryRouter(
    [{ path: '/app/demandes/:id', element: <DemandeDetail /> }],
    { initialEntries: ['/app/demandes/7'] },
  )
  render(
    <QueryClientProvider client={client}>
      <RouterProvider router={router} />
    </QueryClientProvider>,
  )
}

beforeEach(() => sessionStorage.setItem('relais.jeton', 'jeton-test'))
afterEach(() => {
  vi.unstubAllGlobals()
  sessionStorage.clear()
})

describe('DemandeDetail', () => {
  it('montre l’adresse autorisée et permet de choisir une offre', async () => {
    const appel = vi.fn((url: string) => api(String(url)))
    vi.stubGlobal('fetch', appel)
    const user = userEvent.setup()
    monter()

    expect(await screen.findByText('Rue 12, porte bleue')).toBeInTheDocument()
    expect(await screen.findByText('Offres reçues (1)')).toBeInTheDocument()

    await user.click(screen.getByRole('button', { name: 'Choisir cette offre' }))
    await vi.waitFor(() => {
      expect(appel.mock.calls.some(([u]) => String(u).includes('/offres/9/accepter'))).toBe(true)
    })
  })

  it('cache la section offres pour un non-propriétaire', async () => {
    vi.stubGlobal('fetch', vi.fn((url: string) =>
      String(url).includes('/offres')
        ? Promise.resolve(reponse({ message: 'interdit' }, 403))
        : Promise.resolve(reponse({ data: { ...demande, adresse_precise: undefined } })),
    ))
    monter()

    expect(await screen.findByText('Veille sur la maison familiale')).toBeInTheDocument()
    expect(screen.queryByText(/Offres reçues/)).not.toBeInTheDocument()
    expect(screen.queryByText('Rue 12, porte bleue')).not.toBeInTheDocument()
  })

  it('propose une offre quand l’intervenant est validé', async () => {
    vi.stubGlobal('fetch', vi.fn((url: string) => {
      const u = String(url)
      if (u.includes('/auth/me')) {
        return Promise.resolve(reponse({
          data: { id: 5, role: 'INTERVENANT', validation_intervenant: 'VALIDE', pseudonyme: 'koffi_l' },
        }))
      }
      if (u.includes('/offres')) return Promise.resolve(reponse({ message: 'interdit' }, 403))
      return Promise.resolve(reponse({ data: demande }))
    }))
    monter()

    expect(await screen.findByRole('link', { name: 'Faire une offre' })).toBeInTheDocument()
  })
})
