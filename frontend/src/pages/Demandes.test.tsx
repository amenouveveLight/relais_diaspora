import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { RouterProvider, createMemoryRouter } from 'react-router-dom'
import Demandes from './Demandes'

const demande = {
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

function reponse(corps: unknown, statut = 200) {
  return new Response(JSON.stringify(corps), {
    status: statut,
    headers: { 'Content-Type': 'application/json' },
  })
}

function monter(url = '/app/demandes') {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  const router = createMemoryRouter([{ path: '/app/demandes', element: <Demandes /> }], {
    initialEntries: [url],
  })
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

describe('Demandes', () => {
  it('affiche la liste puis filtre par type', async () => {
    const appel = vi.fn<typeof fetch>(() => Promise.resolve(reponse({ data: [demande] })))
    vi.stubGlobal('fetch', appel)
    const user = userEvent.setup()
    monter()

    expect(await screen.findByText('Courses de la semaine')).toBeInTheDocument()
    expect(appel.mock.calls.some(([u]) => String(u).includes('/demandes'))).toBe(true)

    await user.click(screen.getByRole('link', { name: 'Courses' }))
    await vi.waitFor(() => {
      expect(appel.mock.calls.some(([u]) => String(u).includes('type=COURSE'))).toBe(true)
    })
  })
})
