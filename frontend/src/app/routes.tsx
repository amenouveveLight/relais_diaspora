import type { RouteObject } from 'react-router-dom'
import Bienvenue from '../pages/Bienvenue'
import Connexion from '../pages/Connexion'
import Inscription from '../pages/Inscription'
import Otp from '../pages/Otp'
import Composants from '../pages/Composants'
import RequireAuth from './RequireAuth'
import AccueilClient from '../pages/AccueilClient'

export const routes: RouteObject[] = [
  { path: '/', element: <Bienvenue /> },
  { path: '/connexion', element: <Connexion /> },
  { path: '/inscription', element: <Inscription /> },
  { path: '/otp', element: <Otp /> },
  { path: '/app', element: <RequireAuth><AccueilClient /></RequireAuth> },
  ...(import.meta.env.DEV ? [{ path: '/composants', element: <Composants /> }] : []),
]