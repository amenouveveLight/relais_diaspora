import { render, screen } from '@testing-library/react'
import { expect, test } from 'vitest'
import App from './App'

test('affiche le titre du projet', () => {
  render(<App />)
  expect(
    screen.getByText(/Relais Diaspora/),
  ).toBeInTheDocument()
})