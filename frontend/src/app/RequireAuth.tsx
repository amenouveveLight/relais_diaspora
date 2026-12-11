import type { ReactNode } from 'react'
import { Navigate } from 'react-router-dom'
import { lireJeton } from '../lib/session'

export default function RequireAuth({ children }: { children: ReactNode }) {
  return lireJeton() ? children : <Navigate to="/connexion" replace />
}