# ADR 0003 : Connexion en deux étapes (mot de passe, puis code OTP)

## Contexte
Le cahier exige des mots de passe hachés, une connexion et un code OTP simulé. Une connexion par code seul laisserait le mot de passe sans usage.

## Décision
`POST /auth/login` vérifie le mot de passe, puis déclenche l'envoi d'un code à usage unique. `POST /auth/otp/verify` rend le jeton Sanctum. Les deux réponses de la première étape sont identiques que le compte existe ou non, et un hash factice égalise le temps de calcul.

## Conséquences
+ Deux facteurs, pas d'énumération de comptes.
- Deux appels pour se connecter ; l'envoi réel du code (SMS) reste simulé par un port.