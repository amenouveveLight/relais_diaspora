type Props = { taille?: number }

export default function Logo({ taille = 96 }: Props) {
  return (
    <svg
      width={taille}
      height={taille}
      viewBox="0 0 56 56"
      fill="none"
      role="img"
      aria-label="Relais Diaspora"
    >
      <defs>
        <linearGradient id="logo-degrade" x1="0" y1="0" x2="56" y2="56" gradientUnits="userSpaceOnUse">
          <stop stopColor="#E11D48" />
          <stop offset="1" stopColor="#FF4D7A" />
        </linearGradient>
      </defs>
      <rect width="56" height="56" rx="16" fill="url(#logo-degrade)" />
      <path d="M13 40C17 24 29 17 42 19" stroke="#FFFFFF" strokeWidth="4.5" strokeLinecap="round" />
      <circle cx="42" cy="19" r="5.5" fill="#FFFFFF" />
      <path d="M13 40h13" stroke="#FFD3DE" strokeWidth="4.5" strokeLinecap="round" />
    </svg>
  )
}