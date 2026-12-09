import { describe, expect, it } from 'vitest'
import { render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router-dom'
import Bienvenue from './Bienvenue'

describe('Bienvenue', () => {
  it("propose de s'inscrire et de se connecter", () => {
    render(
      <MemoryRouter>
        <Bienvenue />
      </MemoryRouter>,
    )
    expect(screen.getByRole('heading', { name: /missions au pays/i })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Commencer' })).toHaveAttribute('href', '/inscription')
    expect(screen.getByRole('link', { name: /déjà un compte/i })).toHaveAttribute('href', '/connexion')
  })
})