import type { ReactNode } from 'react'
import type { RouteObject } from 'react-router-dom'
import Bienvenue from '../pages/Bienvenue'
import Connexion from '../pages/Connexion'
import Inscription from '../pages/Inscription'
import Otp from '../pages/Otp'
import Composants from '../pages/Composants'
import RequireAuth from './RequireAuth'
import { ExigeDesktop, ExigeMobile } from '../components/GardeAppareil'
import AccueilClient from '../pages/AccueilClient'
import Demandes from '../pages/Demandes'
import DemandeNouvelle from '../pages/DemandeNouvelle'
import DemandeDetail from '../pages/DemandeDetail'
import DemandeOffre from '../pages/DemandeOffre'
import Profil from '../pages/Profil'
import AdminTableauBord from '../pages/AdminTableauBord'
import AdminComptes from '../pages/AdminComptes'

const mobile = (element: ReactNode) => (
  <RequireAuth>
    <ExigeMobile>{element}</ExigeMobile>
  </RequireAuth>
)

export const routes: RouteObject[] = [
  { path: '/', element: <Bienvenue /> },
  { path: '/connexion', element: <Connexion /> },
  { path: '/inscription', element: <Inscription /> },
  { path: '/otp', element: <Otp /> },
  { path: '/app', element: mobile(<AccueilClient />) },
  { path: '/app/demandes', element: mobile(<Demandes />) },
  { path: '/app/demandes/nouvelle', element: mobile(<DemandeNouvelle />) },
  { path: '/app/demandes/:id', element: mobile(<DemandeDetail />) },
  { path: '/app/demandes/:id/offre', element: mobile(<DemandeOffre />) },
  { path: '/app/profil', element: mobile(<Profil />) },
  {
    path: '/admin',
    element: (
      <ExigeDesktop>
        <RequireAuth>
          <AdminTableauBord />
        </RequireAuth>
      </ExigeDesktop>
    ),
  },
  {
    path: '/admin/comptes',
    element: (
      <ExigeDesktop>
        <RequireAuth>
          <AdminComptes />
        </RequireAuth>
      </ExigeDesktop>
    ),
  },
  ...(import.meta.env.DEV ? [{ path: '/composants', element: <Composants /> }] : []),
]
