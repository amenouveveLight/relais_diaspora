import { afterEach, describe, expect, it, vi } from 'vitest'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { RouterProvider, createMemoryRouter } from 'react-router-dom'
import Inscription from './Inscription'

function reponse(statut: number, corps: unknown) {
  return new Response(JSON.stringify(corps), {
    status: statut,
    headers: { 'Content-Type': 'application/json' },
  })
}

function monter() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  const router = createMemoryRouter([{ path: '/inscription', element: <Inscription /> }], {
    initialEntries: ['/inscription'],
  })
  render(
    <QueryClientProvider client={client}>
      <RouterProvider router={router} />
    </QueryClientProvider>,
  )
}

async function remplirClient(user: ReturnType<typeof userEvent.setup>) {
  await user.type(screen.getByLabelText('Nom complet'), 'Akouvi Mensah')
  await user.type(screen.getByLabelText('Pseudonyme'), 'akouvi_m')
  await user.type(screen.getByLabelText('Adresse e-mail'), 'akouvi@exemple.com')
  await user.type(screen.getByLabelText('Téléphone'), '+228 90 12 34 56')
  await user.type(screen.getByLabelText('Mot de passe'), 'Motdepasse123')
  await user.type(screen.getByLabelText('Confirmer le mot de passe'), 'Motdepasse123')
  await user.click(screen.getByRole('checkbox'))
}

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('Inscription', () => {
  it('envoie le compte client à /auth/register puis affiche le succès', async () => {
    const appel = vi.fn(() => Promise.resolve(reponse(201, { data: { id: 1 } })))
    vi.stubGlobal('fetch', appel)
    const user = userEvent.setup()
    monter()

    await remplirClient(user)
    await user.click(screen.getByRole('button', { name: 'Créer mon compte' }))

    expect(await screen.findByText('Inscription réussie')).toBeInTheDocument()
    const [url, options] = appel.mock.calls[0] as unknown as [string, RequestInit]
    expect(url).toContain('/auth/register')
    expect(options.method).toBe('POST')
    const corps = JSON.parse(options.body as string)
    expect(corps.role).toBe('CLIENT')
    expect(corps.politique_acceptee).toBe(true)
    expect(corps).not.toHaveProperty('type_intervenant')
  })

  it('exige le métier pour un intervenant et bloque l’envoi', async () => {
    const appel = vi.fn(() => Promise.resolve(reponse(201, { data: {} })))
    vi.stubGlobal('fetch', appel)
    const user = userEvent.setup()
    monter()

    await user.click(screen.getByRole('radio', { name: /Intervenant/ }))
    await remplirClient(user)
    await user.click(screen.getByRole('button', { name: 'Créer mon compte' }))

    expect(await screen.findByText('Choisissez votre métier.')).toBeInTheDocument()
    expect(appel).not.toHaveBeenCalled()
  })
})
