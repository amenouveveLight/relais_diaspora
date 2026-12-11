import { useState } from 'react'
import { describe, expect, it, vi } from 'vitest'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import ChampCode from './ChampCode'

function Essai({ onChange }: { onChange?: (v: string) => void }) {
  const [v, setV] = useState('')
  return (
    <ChampCode
      valeur={v}
      onChange={(x) => {
        setV(x)
        onChange?.(x)
      }}
    />
  )
}

describe('ChampCode', () => {
  it('passe de case en case en tapant', async () => {
    const surChangement = vi.fn()
    render(<Essai onChange={surChangement} />)
    await userEvent.click(screen.getByLabelText('Chiffre 1'))
    await userEvent.keyboard('1234')
    expect(screen.getByLabelText('Chiffre 4')).toHaveValue('4')
    expect(surChangement).toHaveBeenLastCalledWith('1234')
  })

  it('ignore les lettres', async () => {
    render(<Essai />)
    await userEvent.click(screen.getByLabelText('Chiffre 1'))
    await userEvent.keyboard('ab')
    expect(screen.getByLabelText('Chiffre 1')).toHaveValue('')
  })

  it('accepte un code collé', async () => {
    render(<Essai />)
    await userEvent.click(screen.getByLabelText('Chiffre 1'))
    await userEvent.paste('482915')
    expect(screen.getByLabelText('Chiffre 6')).toHaveValue('5')
  })
})