import { describe, expect, it } from 'vitest'
import { render, screen } from '@testing-library/react'
import Champ from './Champ'

describe('Champ', () => {
  it("relie l'étiquette au champ", () => {
    render(<Champ label="Adresse e-mail" />)
    expect(screen.getByLabelText('Adresse e-mail')).toBeInTheDocument()
  })

  it("signale l'erreur au lecteur d'écran", () => {
    render(<Champ label="Mot de passe" erreur="10 caractères minimum." />)
    const champ = screen.getByLabelText('Mot de passe')
    expect(champ).toHaveAttribute('aria-invalid', 'true')
    expect(screen.getByRole('alert')).toHaveTextContent('10 caractères minimum.')
  })
})