import { describe, expect, it, vi } from 'vitest'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import Bouton from './Bouton'

describe('Bouton', () => {
  it('appelle onClick au clic', async () => {
    const clic = vi.fn()
    render(<Bouton onClick={clic}>Continuer</Bouton>)
    await userEvent.click(screen.getByRole('button', { name: 'Continuer' }))
    expect(clic).toHaveBeenCalledOnce()
  })

  it('ne réagit pas quand il est désactivé', async () => {
    const clic = vi.fn()
    render(<Bouton disabled onClick={clic}>Continuer</Bouton>)
    await userEvent.click(screen.getByRole('button'))
    expect(clic).not.toHaveBeenCalled()
  })

  it('se bloque et annonce le chargement', () => {
    render(<Bouton chargement>Continuer</Bouton>)
    const bouton = screen.getByRole('button')
    expect(bouton).toBeDisabled()
    expect(bouton).toHaveAttribute('aria-busy', 'true')
    expect(bouton).toHaveTextContent('Patientez')
  })
})