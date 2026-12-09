import { Link, type LinkProps } from 'react-router-dom'
import { classesBouton, type Variante } from './boutonStyles'

type Props = LinkProps & { variante?: Variante }

export default function BoutonLien({ variante = 'primaire', className, ...reste }: Props) {
  return <Link className={classesBouton(variante, className)} {...reste} />
}