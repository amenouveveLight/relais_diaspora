import { describe, expect, it } from 'vitest'
import { render, screen } from '@testing-library/react'
import { RouterProvider, createMemoryRouter } from 'react-router-dom'
import { routes } from './app/routes'

function afficher(chemin: string) {
  const router = createMemoryRouter(routes, { initialEntries: [chemin] })
  render(<RouterProvider router={router} />)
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
})