import type { RouteObject } from 'react-router-dom'
import Bienvenue from '../pages/Bienvenue'
import Connexion from '../pages/Connexion'
import Inscription from '../pages/Inscription'
import Otp from '../pages/Otp'
import Composants from '../pages/Composants'
import RequireAuth from './RequireAuth'
import AccueilClient from '../pages/AccueilClient'
import Demandes from '../pages/Demandes'
import DemandeNouvelle from '../pages/DemandeNouvelle'
import DemandeDetail from '../pages/DemandeDetail'
import DemandeOffre from '../pages/DemandeOffre'
import Profil from '../pages/Profil'

export const routes: RouteObject[] = [
  { path: '/', element: <Bienvenue /> },
  { path: '/connexion', element: <Connexion /> },
  { path: '/inscription', element: <Inscription /> },
  { path: '/otp', element: <Otp /> },
  { path: '/app', element: <RequireAuth><AccueilClient /></RequireAuth> },
  { path: '/app/demandes', element: <RequireAuth><Demandes /></RequireAuth> },
  { path: '/app/demandes/nouvelle', element: <RequireAuth><DemandeNouvelle /></RequireAuth> },
  { path: '/app/demandes/:id', element: <RequireAuth><DemandeDetail /></RequireAuth> },
  { path: '/app/demandes/:id/offre', element: <RequireAuth><DemandeOffre /></RequireAuth> },
  { path: '/app/profil', element: <RequireAuth><Profil /></RequireAuth> },
  ...(import.meta.env.DEV ? [{ path: '/composants', element: <Composants /> }] : []),
]
