import { describe, expect, it } from 'vitest'
import { render, screen } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { RouterProvider, createMemoryRouter } from 'react-router-dom'
import { routes } from './app/routes'

import type { InitialEntry } from 'react-router-dom'

function afficher(entree: InitialEntry) {
  const client = new QueryClient({ defaultOptions: { mutations: { retry: false } } })
  const router = createMemoryRouter(routes, { initialEntries: [entree] })
  render(
    <QueryClientProvider client={client}>
      <RouterProvider router={router} />
    </QueryClientProvider>,
  )
}

describe('routes', () => {
  it("affiche l'écran de bienvenue", () => {
    afficher('/')
    expect(screen.getByRole('heading', { name: /missions au pays/i })).toBeInTheDocument()
  })

  it("affiche l'écran de connexion", () => {
    afficher('/connexion')
    // Un h1 mobile (EnTete) et un h1 desktop (AuthLayout) coexistent dans le DOM ;
    // seul l'un est visible selon la taille d'écran.
    expect(screen.getAllByRole('heading', { name: /bon retour/i }).length).toBeGreaterThan(0)
  })

  it("affiche l'écran d'inscription", () => {
    afficher('/inscription')
    expect(screen.getAllByRole('heading', { name: /créer un compte/i }).length).toBeGreaterThan(0)
  })

  it("renvoie vers la connexion quand on ouvre l'écran du code sans e-mail", () => {
  afficher('/otp')
  expect(screen.getAllByRole('heading', { name: /bon retour/i }).length).toBeGreaterThan(0)
})

it("affiche l'écran du code quand l'e-mail est connu", () => {
  afficher({ pathname: '/otp', state: { email: 'ama@exemple.com' } })
  expect(screen.getAllByRole('heading', { name: /code reçu/i }).length).toBeGreaterThan(0)
})
})