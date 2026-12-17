import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { RouterProvider, createMemoryRouter } from 'react-router-dom'
import Profil from './Profil'

const profil = {
  data: {
    id: 2,
    nom: 'Awa Mensah',
    pseudonyme: 'livreur_demo',
    email: 'awa@example.com',
    telephone: '+228 90 00 00 00',
    role: 'INTERVENANT',
    statut: 'ACTIF',
    validation_intervenant: 'EN_ATTENTE',
  },
}

function reponse(statut: number, corps: unknown) {
  return new Response(corps === null ? null : JSON.stringify(corps), {
    status: statut,
    headers: { 'Content-Type': 'application/json' },
  })
}

function monter() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  const router = createMemoryRouter(
    [
      { path: '/app/profil', element: <Profil /> },
      { path: '/connexion', element: <p>page connexion</p> },
    ],
    { initialEntries: ['/app/profil'] },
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

describe('Profil', () => {
  it('affiche les informations du compte et le statut de validation', async () => {
    vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(reponse(200, profil))))
    monter()

    expect(await screen.findByText('Awa Mensah')).toBeInTheDocument()
    expect(screen.getByText('livreur_demo')).toBeInTheDocument()
    expect(screen.getByText('Intervenant')).toBeInTheDocument()
    expect(screen.getByText('En attente de validation')).toBeInTheDocument()
  })

  it('déconnecte et efface la session', async () => {
    const appel = vi.fn((url: string) =>
      Promise.resolve(url.endsWith('/auth/logout') ? reponse(204, null) : reponse(200, profil)),
    )
    vi.stubGlobal('fetch', appel)
    monter()

    await userEvent.click(await screen.findByRole('button', { name: 'Se déconnecter' }))
    expect(await screen.findByText('page connexion')).toBeInTheDocument()
    expect(sessionStorage.getItem('relais.jeton')).toBeNull()
    expect(sessionStorage.getItem('relais.profil')).toBeNull()
  })
})
