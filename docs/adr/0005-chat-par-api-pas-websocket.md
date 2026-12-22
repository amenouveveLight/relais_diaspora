# ADR 0005 : Chat par l'API plutôt que par WebSocket

## Contexte
Le cahier exige que le chat passe par l'API et que chaque message soit analysé côté serveur avant diffusion. Un WebSocket direct contournerait le middleware de détection.

## Options

1. **WebSocket direct** : Messages envoyés directement via WebSocket
   - Avantage : Latence minimale
   - Inconvénient : Impossible d'appliquer le middleware de détection, contournement possible

2. **API pour envoi, WebSocket pour diffusion** : POST sur l'API, puis broadcast via WebSocket
   - Avantage : Middleware applicable, diffusion temps réel
   - Inconvénient : Un appel réseau supplémentaire

3. **API pour envoi et diffusion** : POST sur l'API, polling ou Server-Sent Events pour réception
   - Avantage : Analyse systématique, pas de WebSocket
   - Inconvénient : Pas de temps réel optimal

## Décision
POST sur l'API pour l'envoi avec middleware `AnalyserMessage`, puis broadcast via Laravel Reverb (WebSocket) pour la diffusion. Le middleware détecte les contacts et masque le texte avant la diffusion.

## Conséquences
+ Toute tentative d'échange de contact est interceptée
+ L'historique reste consultable
+ La diffusion reste en temps réel
- Un aller-retour serveur supplémentaire par message
