import { afterEach, describe, expect, it, vi } from 'vitest'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { RouterProvider, createMemoryRouter } from 'react-router-dom'
import Connexion from './Connexion'

function afficher() {
  const client = new QueryClient({ defaultOptions: { mutations: { retry: false } } })
  const router = createMemoryRouter(
    [
      { path: '/connexion', element: <Connexion /> },
      { path: '/otp', element: <p>page du code</p> },
    ],
    { initialEntries: ['/connexion'] },
  )
  render(
    <QueryClientProvider client={client}>
      <RouterProvider router={router} />
    </QueryClientProvider>,
  )
}

function reponse(statut: number, corps: unknown) {
  return new Response(JSON.stringify(corps), {
    status: statut,
    headers: { 'Content-Type': 'application/json' },
  })
}

afterEach(() => vi.unstubAllGlobals())

describe('Connexion', () => {
  it('refuse un formulaire vide sans appeler le serveur', async () => {
    const appel = vi.fn()
    vi.stubGlobal('fetch', appel)
    afficher()
    await userEvent.click(screen.getByRole('button', { name: 'Se connecter' }))
    expect(screen.getByText('Saisissez votre adresse e-mail.')).toBeInTheDocument()
    expect(screen.getByText('Saisissez votre mot de passe.')).toBeInTheDocument()
    expect(appel).not.toHaveBeenCalled()
  })

  it('envoie les identifiants puis ouvre la saisie du code', async () => {
    const appel = vi.fn().mockResolvedValue(reponse(202, { message: 'ok' }))
    vi.stubGlobal('fetch', appel)
    afficher()
    await userEvent.type(screen.getByLabelText('Adresse e-mail'), 'ama@exemple.com')
    await userEvent.type(screen.getByLabelText('Mot de passe'), 'motdepasse1')
    await userEvent.click(screen.getByRole('button', { name: 'Se connecter' }))

    expect(await screen.findByText('page du code')).toBeInTheDocument()
    const [url, options] = appel.mock.calls[0]
    expect(url).toMatch(/\/auth\/login$/)
    expect(JSON.parse(options.body)).toEqual({
      email: 'ama@exemple.com',
      mot_de_passe: 'motdepasse1',
    })
  })

  it('affiche les erreurs de validation du serveur (422)', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue(
        reponse(422, { message: 'Invalide', errors: { email: ['Adresse refusée par le serveur.'] } }),
      ),
    )
    afficher()
    await userEvent.type(screen.getByLabelText('Adresse e-mail'), 'ama@exemple.com')
    await userEvent.type(screen.getByLabelText('Mot de passe'), 'motdepasse1')
    await userEvent.click(screen.getByRole('button', { name: 'Se connecter' }))
    expect(await screen.findByText('Adresse refusée par le serveur.')).toBeInTheDocument()
  })

  it('prévient en cas de trop de tentatives (429)', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(reponse(429, { message: 'Too many' })))
    afficher()
    await userEvent.type(screen.getByLabelText('Adresse e-mail'), 'ama@exemple.com')
    await userEvent.type(screen.getByLabelText('Mot de passe'), 'motdepasse1')
    await userEvent.click(screen.getByRole('button', { name: 'Se connecter' }))
    expect(await screen.findByText(/trop de tentatives/i)).toBeInTheDocument()
  })
})