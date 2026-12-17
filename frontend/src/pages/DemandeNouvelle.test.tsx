import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { RouterProvider, createMemoryRouter } from 'react-router-dom'
import DemandeNouvelle from './DemandeNouvelle'

function reponse(corps: unknown, statut = 200) {
  return new Response(JSON.stringify(corps), {
    status: statut,
    headers: { 'Content-Type': 'application/json' },
  })
}

function monter() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  const router = createMemoryRouter(
    [
      { path: '/app/demandes/nouvelle', element: <DemandeNouvelle /> },
      { path: '/app/demandes/:id', element: <p>page detail</p> },
    ],
    { initialEntries: ['/app/demandes/nouvelle'] },
  )
  render(
    <QueryClientProvider client={client}>
      <RouterProvider router={router} />
    </QueryClientProvider>,
  )
}

async function remplirSocle(user: ReturnType<typeof userEvent.setup>) {
  await user.type(screen.getByLabelText('Titre'), 'Courses de la semaine')
  await user.type(screen.getByLabelText('Description'), 'Pour ma mère à Lomé.')
  await user.type(screen.getByLabelText('Lieu'), 'Lomé')
}

beforeEach(() => sessionStorage.setItem('relais.jeton', 'jeton-test'))
afterEach(() => {
  vi.unstubAllGlobals()
  sessionStorage.clear()
})

describe('DemandeNouvelle', () => {
  it('bloque une course sans budget ni article', async () => {
    const appel = vi.fn<typeof fetch>(() => Promise.resolve(reponse({ data: {} }, 201)))
    vi.stubGlobal('fetch', appel)
    const user = userEvent.setup()
    monter()

    await user.click(screen.getByRole('radio', { name: /Course/ }))
    await remplirSocle(user)
    await user.click(screen.getByRole('button', { name: 'Publier la demande' }))

    expect(await screen.findByText(/Budget plafond requis/)).toBeInTheDocument()
    expect(appel.mock.calls.some(([u]) => String(u).includes('/demandes'))).toBe(false)
  })

  it('envoie une course complète avec lignes et budget', async () => {
    const appel = vi.fn<typeof fetch>(() =>
      Promise.resolve(reponse({ data: { id_demande: 42, statut: 'PUBLIEE' } }, 201)),
    )
    vi.stubGlobal('fetch', appel)
    const user = userEvent.setup()
    monter()

    await user.click(screen.getByRole('radio', { name: /Course/ }))
    await remplirSocle(user)
    await user.type(screen.getByLabelText('Budget plafond (FCFA)'), '15000')
    await user.type(screen.getByLabelText('Article 1'), 'Riz 5 kg')
    await user.click(screen.getByRole('button', { name: 'Publier la demande' }))

    expect(await screen.findByText('page detail')).toBeInTheDocument()
    const appelDemande = appel.mock.calls.find(([u]) => String(u).includes('/demandes'))
    expect(appelDemande).toBeDefined()
    const corps = JSON.parse(String(appelDemande?.[1]?.body))
    expect(corps.type).toBe('COURSE')
    expect(corps.budget_max).toBe(15000)
    expect(corps.lignes).toEqual([{ libelle: 'Riz 5 kg', quantite: 1, prix_max: null }])
  })

  it('affiche le champ propre au type et l’envoie dans details', async () => {
    const appel = vi.fn<typeof fetch>(() =>
      Promise.resolve(reponse({ data: { id_demande: 43, statut: 'PUBLIEE' } }, 201)),
    )
    vi.stubGlobal('fetch', appel)
    const user = userEvent.setup()
    monter()

    await user.click(screen.getByRole('radio', { name: /Service/ }))
    await remplirSocle(user)
    await user.type(screen.getByLabelText('Rendez-vous souhaité'), 'Mardi à 14 h')
    await user.click(screen.getByRole('button', { name: 'Publier la demande' }))

    expect(await screen.findByText('page detail')).toBeInTheDocument()
    const appelDemande = appel.mock.calls.find(([u]) => String(u).includes('/demandes'))
    const corps = JSON.parse(String(appelDemande?.[1]?.body))
    expect(corps.details).toEqual({ rendez_vous: 'Mardi à 14 h' })
  })
})
