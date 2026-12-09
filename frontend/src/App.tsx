import { createBrowserRouter, RouterProvider } from 'react-router-dom'
import { Providers } from './app/providers'
import { routes } from './app/routes'
import BandeauHorsConnexion from './components/layout/BandeauHorsConnexion'

const router = createBrowserRouter(routes)

export default function App() {
  return (
    <Providers>
      <BandeauHorsConnexion />
      <RouterProvider router={router} />
    </Providers>
  )
}