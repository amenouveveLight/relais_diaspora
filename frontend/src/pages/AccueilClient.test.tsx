import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { RouterProvider, createMemoryRouter } from 'react-router-dom'
import AccueilClient from './AccueilClient'

const profil = { data: { id: 1, pseudonyme: 'client_demo', role: 'CLIENT' } }

function reponse(statut: number, corps: unknown) {
  return new Response(corps === null ? null : JSON.stringify(corps), {
    status: statut,
    headers: { 'Content-Type': 'application/json' },
  })
}

beforeEach(() => sessionStorage.setItem('relais.jeton', 'jeton-test'))
afterEach(() => {
  vi.unstubAllGlobals()
  sessionStorage.clear()
})

describe('AccueilClient', () => {
  it('révoque le jeton côté serveur puis efface la session', async () => {
    const appel = vi.fn((url: string) =>
      Promise.resolve(url.endsWith('/auth/logout') ? reponse(204, null) : reponse(200, profil)),
    )
    vi.stubGlobal('fetch', appel)
    const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
    const router = createMemoryRouter(
      [
        { path: '/app', element: <AccueilClient /> },
        { path: '/connexion', element: <p>page connexion</p> },
      ],
      { initialEntries: ['/app'] },
    )
    render(
      <QueryClientProvider client={client}>
        <RouterProvider router={router} />
      </QueryClientProvider>,
    )

    await userEvent.click(await screen.findByRole('button', { name: 'Se déconnecter' }))
    expect(await screen.findByText('page connexion')).toBeInTheDocument()
    expect(sessionStorage.getItem('relais.jeton')).toBeNull()
    const appelLogout = appel.mock.calls.find(([url]) => url.endsWith('/auth/logout'))
    expect(appelLogout).toBeDefined()
  })

  it('affiche le statut de validation d’un intervenant en attente', async () => {
    const intervenant = {
      data: {
        id: 2,
        pseudonyme: 'livreur_demo',
        role: 'INTERVENANT',
        validation_intervenant: 'EN_ATTENTE',
      },
    }
    vi.stubGlobal(
      'fetch',
      vi.fn(() => Promise.resolve(reponse(200, intervenant))),
    )
    const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
    const router = createMemoryRouter([{ path: '/app', element: <AccueilClient /> }], {
      initialEntries: ['/app'],
    })
    render(
      <QueryClientProvider client={client}>
        <RouterProvider router={router} />
      </QueryClientProvider>,
    )

    expect(await screen.findByText('Validation en cours')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Voir les missions' })).toBeInTheDocument()
  })

  it('affiche le statut validé d’un intervenant', async () => {
    const intervenant = {
      data: {
        id: 3,
        pseudonyme: 'gardien_demo',
        role: 'INTERVENANT',
        validation_intervenant: 'VALIDE',
      },
    }
    vi.stubGlobal(
      'fetch',
      vi.fn(() => Promise.resolve(reponse(200, intervenant))),
    )
    const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
    const router = createMemoryRouter([{ path: '/app', element: <AccueilClient /> }], {
      initialEntries: ['/app'],
    })
    render(
      <QueryClientProvider client={client}>
        <RouterProvider router={router} />
      </QueryClientProvider>,
    )

    expect(await screen.findByText('Compte validé')).toBeInTheDocument()
  })
})