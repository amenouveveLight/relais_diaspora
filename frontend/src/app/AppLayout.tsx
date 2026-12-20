import type { ReactNode } from 'react'
import NavWeb from '../components/layout/NavWeb'

export default function AppLayout({ children }: { children: ReactNode }) {
  return (
    <div className="flex min-h-dvh bg-fond">
      <NavWeb />
      <div className="min-w-0 flex-1">{children}</div>
    </div>
  )
}
