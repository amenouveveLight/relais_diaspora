import { describe, expect, it } from 'vitest'
import { render, screen } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { RouterProvider, createMemoryRouter } from 'react-router-dom'
import { routes } from './app/routes'

function afficher(chemin: string) {
  const client = new QueryClient({ defaultOptions: { mutations: { retry: false } } })
  const router = createMemoryRouter(routes, { initialEntries: [chemin] })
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
    expect(screen.getByRole('heading', { name: /bon retour/i })).toBeInTheDocument()
  })

  it("affiche l'écran d'inscription", () => {
    afficher('/inscription')
    expect(screen.getByRole('heading', { name: /créer un compte/i })).toBeInTheDocument()
  })

  it("affiche l'écran OTP", () => {
    afficher('/otp')
    expect(screen.getByRole('heading', { name: /code reçu/i })).toBeInTheDocument()
  })
})