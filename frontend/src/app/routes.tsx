import type { RouteObject } from 'react-router-dom'
import Bienvenue from '../pages/Bienvenue'
import Connexion from '../pages/Connexion'
import Inscription from '../pages/Inscription'
import Otp from '../pages/Otp'
import Composants from '../pages/Composants'

export const routes: RouteObject[] = [
  { path: '/', element: <Bienvenue /> },
  { path: '/connexion', element: <Connexion /> },
  { path: '/inscription', element: <Inscription /> },
  { path: '/otp', element: <Otp /> },

  ...(import.meta.env.DEV ? [{ path: '/composants', element: <Composants /> }] : []),
]