import { openDB, type IDBPDatabase } from 'idb'
import { useEffect, useState } from 'react'
import type { Demande } from '../api/demandes'

const NOM_DB = 'relais-hors-ligne'
const STORE = 'demandes'

let base: Promise<IDBPDatabase> | null = null

function baseDonnees() {
  base ??= openDB(NOM_DB, 1, {
    upgrade(db) {
      if (!db.objectStoreNames.contains(STORE)) {
        db.createObjectStore(STORE, { keyPath: 'id_demande' })
      }
    },
  })
  return base
}

export async function mettreDemandesEnCache(demandes: Demande[]) {
  const db = await baseDonnees()
  const tx = db.transaction(STORE, 'readwrite')
  await Promise.all(demandes.map((d) => tx.store.put(d)))
  await tx.done
}

export async function mettreDemandeEnCache(demande: Demande) {
  const db = await baseDonnees()
  await db.put(STORE, demande)
}

export async function lireDemandesEnCache(): Promise<Demande[]> {
  const db = await baseDonnees()
  return db.getAll(STORE)
}

export async function lireDemandeEnCache(id: number): Promise<Demande | undefined> {
  const db = await baseDonnees()
  return db.get(STORE, id)
}

export function useEnLigne() {
  const [enLigne, setEnLigne] = useState(() => navigator.onLine)

  useEffect(() => {
    const maj = () => setEnLigne(navigator.onLine)
    window.addEventListener('online', maj)
    window.addEventListener('offline', maj)
    return () => {
      window.removeEventListener('online', maj)
      window.removeEventListener('offline', maj)
    }
  }, [])

  return enLigne
}
