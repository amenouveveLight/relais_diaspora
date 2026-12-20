import type { ReactNode } from 'react'
import { Navigate } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { moi } from '../../api/auth'
import { ErreurApi } from '../../api/client'
import { effacerJeton, lireJeton } from '../../lib/session'
import AdminLayout from './AdminLayout'
import Bandeau from '../../components/ui/Bandeau'

const ROLES_ADMIN = ['RESPONSABLE', 'ADMINISTRATEUR', 'ADMIN']

export default function GardeAdmin({ children }: { children: ReactNode }) {
  const jeton = lireJeton()
  const { data, error, isPending } = useQuery({
    queryKey: ['moi'],
    queryFn: () => moi(jeton as string),
    retry: false,
    enabled: Boolean(jeton),
  })

  if (!jeton) return <Navigate to="/connexion" replace />
  if (error instanceof ErreurApi && error.statut === 401) {
    effacerJeton()
    return <Navigate to="/connexion" replace />
  }
  if (isPending) {
    return (
      <AdminLayout>
        <p className="text-gris-500">Chargement…</p>
      </AdminLayout>
    )
  }

  const role = data?.data.role
  if (!role || !ROLES_ADMIN.includes(role)) {
    return (
      <AdminLayout>
        <Bandeau type="erreur" titre="Accès réservé">
          Le back-office est réservé aux comptes responsable et administrateur.
        </Bandeau>
      </AdminLayout>
    )
  }

  return <AdminLayout>{children}</AdminLayout>
}
