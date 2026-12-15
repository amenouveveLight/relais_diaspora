import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { RouterProvider, createMemoryRouter } from 'react-router-dom'
import DemandeOffre from './DemandeOffre'

const profilIntervenant = {
  data: { id: 5, role: 'INTERVENANT', validation_intervenant: 'VALIDE', pseudonyme: 'koffi_l' },
}

const demande = {
  id_demande: 7,
  type: 'MAISON',
  titre: 'Veille sur la maison familiale',
  description: 'Passer deux fois par semaine.',
  lieu: 'Lomé',
  budget_max: 10000,
  delai_souhaite: null,
  details: null,
  statut: 'PUBLIEE',
  date_creation: '2026-12-10T10:00:00+00:00',
}

const offre = {
  id_offre: 9,
  demande_id: 7,
  intervenant_id: 5,
  proposition: 'Je passe le lundi et le jeudi.',
  montant: 8000,
  delai_jours: 2,
  statut: 'EN_ATTENTE',
  date_creation: '2026-12-10T12:00:00+00:00',
}

function reponse(corps: unknown, statut = 200) {
  return new Response(JSON.stringify(corps), {
    status: statut,
    headers: { 'Content-Type': 'application/json' },
  })
}

function api(url: string, options?: RequestInit) {
  const u = String(url)
  if (u.includes('/auth/me')) return Promise.resolve(reponse(profilIntervenant))
  if (options?.method === 'POST') return Promise.resolve(reponse({ data: offre }, 201))
  return Promise.resolve(reponse({ data: demande }))
}

function monter() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  const router = createMemoryRouter(
    [
      { path: '/app/demandes/:id/offre', element: <DemandeOffre /> },
      { path: '/app/demandes/:id', element: <p>page detail</p> },
    ],
    { initialEntries: ['/app/demandes/7/offre'] },
  )
  render(
    <QueryClientProvider client={client}>
      <RouterProvider router={router} />
    </QueryClientProvider>,
  )
}

async function remplir(user: ReturnType<typeof userEvent.setup>, montant: string) {
  await user.type(screen.getByLabelText('Votre proposition'), 'Je m’en occupe.')
  await user.type(screen.getByLabelText('Montant (FCFA)'), montant)
  await user.type(screen.getByLabelText('Délai (jours)'), '2')
}

beforeEach(() => sessionStorage.setItem('relais.jeton', 'jeton-test'))
afterEach(() => {
  vi.unstubAllGlobals()
  sessionStorage.clear()
})

describe('DemandeOffre', () => {
  it('envoie l’offre à POST /demandes/{id}/offres', async () => {
    const appel = vi.fn<typeof fetch>((url, options) => api(String(url), options))
    vi.stubGlobal('fetch', appel)
    const user = userEvent.setup()
    monter()

    await remplir(user, '8000')
    await user.click(screen.getByRole('button', { name: 'Envoyer mon offre' }))

    expect(await screen.findByText('page detail')).toBeInTheDocument()
    const post = appel.mock.calls.find(([, options]) => options?.method === 'POST')
    expect(String(post?.[0])).toContain('/demandes/7/offres')
    const corps = JSON.parse(String(post?.[1]?.body))
    expect(corps).toEqual({ proposition: 'Je m’en occupe.', montant: 8000, delai_jours: 2 })
  })

  it('bloque un montant au-dessus du budget plafond', async () => {
    const appel = vi.fn<typeof fetch>((url, options) => api(String(url), options))
    vi.stubGlobal('fetch', appel)
    const user = userEvent.setup()
    monter()

    await remplir(user, '12000')
    await user.click(screen.getByRole('button', { name: 'Envoyer mon offre' }))

    expect(await screen.findByText(/Au-dessus du budget plafond/)).toBeInTheDocument()
    expect(appel.mock.calls.some(([, options]) => options?.method === 'POST')).toBe(false)
  })
})
