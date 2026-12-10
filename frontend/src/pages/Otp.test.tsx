import { afterEach, describe, expect, it, vi } from 'vitest'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { RouterProvider, createMemoryRouter } from 'react-router-dom'
import Otp from './Otp'

function afficher(entree: string | { pathname: string; state: unknown }) {
  const client = new QueryClient({ defaultOptions: { mutations: { retry: false } } })
  const router = createMemoryRouter(
    [
      { path: '/otp', element: <Otp /> },
      { path: '/connexion', element: <p>page connexion</p> },
      { path: '/app', element: <p>espace connecté</p> },
    ],
    { initialEntries: [entree] },
  )
  render(
    <QueryClientProvider client={client}>
      <RouterProvider router={router} />
    </QueryClientProvider>,
  )
}

const avecEmail = { pathname: '/otp', state: { email: 'ama@exemple.com' } }

function reponse(statut: number, corps: unknown) {
  return new Response(JSON.stringify(corps), {
    status: statut,
    headers: { 'Content-Type': 'application/json' },
  })
}

afterEach(() => {
  vi.unstubAllGlobals()
  sessionStorage.clear()
})

describe('Otp', () => {
  it("renvoie vers la connexion sans e-mail", () => {
    afficher('/otp')
    expect(screen.getByText('page connexion')).toBeInTheDocument()
  })

  it('garde le jeton et ouvre l’espace connecté', async () => {
    const appel = vi.fn().mockResolvedValue(reponse(200, { token: 'jeton-test' }))
    vi.stubGlobal('fetch', appel)
    afficher(avecEmail)
    await userEvent.click(screen.getByLabelText('Chiffre 1'))
    await userEvent.keyboard('123456')
    expect(await screen.findByText('espace connecté')).toBeInTheDocument()
    expect(sessionStorage.getItem('relais.jeton')).toBe('jeton-test')
    expect(JSON.parse(appel.mock.calls[0][1].body)).toEqual({
      email: 'ama@exemple.com',
      code: '123456',
    })
  })

  it('affiche un message unique pour un code refusé', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(reponse(400, { message: 'x' })))
    afficher(avecEmail)
    await userEvent.click(screen.getByLabelText('Chiffre 1'))
    await userEvent.keyboard('123456')
    expect(await screen.findByText(/invalide ou expiré/i)).toBeInTheDocument()
    expect(sessionStorage.getItem('relais.jeton')).toBeNull()
  })
})