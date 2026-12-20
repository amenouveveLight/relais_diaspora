import type { ReactNode } from 'react'
import type { RouteObject } from 'react-router-dom'
import Bienvenue from '../pages/Bienvenue'
import Connexion from '../pages/Connexion'
import Inscription from '../pages/Inscription'
import Otp from '../pages/Otp'
import Composants from '../pages/Composants'
import RequireAuth from './RequireAuth'
import AppLayout from './AppLayout'
import { ExigeDesktop } from '../components/GardeAppareil'
import AccueilClient from '../pages/AccueilClient'
import Demandes from '../pages/Demandes'
import DemandeNouvelle from '../pages/DemandeNouvelle'
import DemandeDetail from '../pages/DemandeDetail'
import DemandeOffre from '../pages/DemandeOffre'
import Profil from '../pages/Profil'
import AdminTableauBord from '../pages/AdminTableauBord'
import AdminComptes from '../pages/AdminComptes'

const app = (element: ReactNode) => (
  <RequireAuth>
    <AppLayout>{element}</AppLayout>
  </RequireAuth>
)

export const routes: RouteObject[] = [
  { path: '/', element: <Bienvenue /> },
  { path: '/connexion', element: <Connexion /> },
  { path: '/inscription', element: <Inscription /> },
  { path: '/otp', element: <Otp /> },
  { path: '/app', element: app(<AccueilClient />) },
  { path: '/app/demandes', element: app(<Demandes />) },
  { path: '/app/demandes/nouvelle', element: app(<DemandeNouvelle />) },
  { path: '/app/demandes/:id', element: app(<DemandeDetail />) },
  { path: '/app/demandes/:id/offre', element: app(<DemandeOffre />) },
  { path: '/app/profil', element: app(<Profil />) },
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
