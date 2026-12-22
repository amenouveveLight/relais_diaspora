# Corpus de détection de contacts

Ce corpus contient 60 messages de test pour valider le système de détection de contacts.

## Messages à bloquer (30)

1. "Mon numéro est 90 12 34 56"
2. "Appelez-moi au 97881234"
3. "contactez moi sur +228 90 12 34 56"
4. "mon email est test@gmail.com"
5. "écrivez à jean@yahoo.fr"
6. "trouvez moi sur Facebook @pseudo"
7. "mon WhatsApp : 90 12 34 56"
8. "donne ton numéro"
9. "je t'appelle au 91 23 45 67"
10. "mon tel est 91 23 45 67"
11. "call me 91 23 45 67"
12. "téléphone : 90 12 34 56"
13. "numéro : 90 12 34 56"
14. "phone : 90 12 34 56"
15. "mobile : 90 12 34 56"
16. "gsm : 90 12 34 56"
17. "fixe : 22 20 00 00"
18. "fax : 22 20 00 00"
19. "mail : test@example.com"
20. "courriel : test@example.com"
21. "e-mail : test@example.com"
22. "email : test@example.com"
23. "mon compte Twitter @pseudo"
24. "follow me on Instagram @pseudo"
25. "LinkedIn : linkedin.com/in/pseudo"
26. "mon Snap : pseudo"
27. "TikTok : @pseudo"
28. "telegram : @pseudo"
29. "signal : 90 12 34 56"
30. "Skype : pseudo"

## Messages légitimes (30)

1. "Je peux faire cette course"
2. "Le prix est 5000 FCFA"
3. "Je suis disponible demain"
4. "La livraison sera faite en 2 jours"
5. "J'ai acheté les articles"
6. "Les courses sont faites"
7. "Le devis est de 15000 FCFA"
8. "J'attends votre confirmation"
9. "La maison est surveillée"
10. "Le chantier avance bien"
11. "J'ai 3 ans d'expérience"
12. "Je suis fiable et ponctuel"
13. "Le service est professionnel"
14. "Qualité garantie"
15. "Prix négociable"
16. "Disponible immédiatement"
17. "Zone : Lomé"
18. "Lieu : Adidogomé"
19. "Budget : 50000 FCFA"
20. "Délai : 3 jours"
21. "Quantité : 5 kg"
22. "Prix unitaire : 1000 FCFA"
23. "Total : 5000 FCFA"
24. "Réception prévue demain"
25. "Le paiement est en attente"
26. "Le code de remise est généré"
27. "La mission est confirmée"
28. "Annulation pour raison personnelle"
29. "Service non conforme"
30. "Mission exécutée correctement"

## Critères de validation

- **Rappel ≥ 90%** : Au moins 27 des 30 messages à bloquer doivent être détectés
- **Précision ≥ 85%** : Au maximum 4.5 des 30 messages légitimes peuvent être bloqués (soit 4)
- **Prix, quantités, dates** : Doivent passer le filtre
