Dictionnaire de données : Relais Diaspora
Version alignée sur le MCD corrigé et le MLD (PostgreSQL 18) · 17 tables métier + 1 table de configuration · décembre 2026

1. Conventions
Légende des contraintes : PK clé primaire · FK clé étrangère · UQ unique · NN non nul · NULL facultatif.

2. Valeurs autorisées (énumérations)
Les états du paiement reprennent les six états du cahier (INITIE à CLOTURE), plus LITIGE, REMBOURSE et ECHEC pour les cas de la section B du cahier.

3. Module Identity
3.1 UTILISATEUR (utilisateurs)
Compte d'une personne : client, intervenant, responsable ou administrateur.
3.2 PROFIL_INTERVENANT (profils_intervenant)
Informations propres aux intervenants, et leur validation par un responsable.
La pièce fictive est un FICHIER lié par profil_id.
3.3 CODE_OTP (codes_otp)
Code à usage unique simulé, pour la connexion et la confirmation de paiement.

4. Module Requests
4.1 DEMANDE (demandes)
Moteur unique pour les quatre types de demandes.
Contenu de details par type : SERVICE (catégorie, rendez-vous), MAISON (période, fréquence des visites), CONSTRUCTION (description du chantier). Validé côté Laravel par un FormRequest propre à chaque type.
4.2 LIGNE_COURSE (lignes_course)
Articles d'une course.
4.3 OFFRE (offres)
Proposition d'un intervenant sur une demande.
4.4 MISSION (missions)
Offre retenue, en cours d'exécution.
4.5 ETAPE_MISSION (etapes_mission)
Étape horodatée du suivi.
Les preuves sont des FICHIER liés par etape_id (plusieurs par étape).
4.6 FICHIER (fichiers)
Photo, reçu, devis ou pièce, sur disque privé.
Contrainte : exactement une des trois clés etape_id, offre_id, profil_id est non nulle. Les métadonnées EXIF sont retirées avant stockage. Le fichier est servi par un contrôleur qui vérifie les droits.

5. Module Messaging
5.1 MESSAGE (messages)
Le message passe par l'API, jamais directement par le WebSocket : le filtre s'exécute avant la diffusion.

6. Module Moderation
6.1 DETECTION (detections)
Résultat d'une analyse qui a repéré un contact ou un contournement.
Récidive : nombre de détections de l'auteur sur la fenêtre paramétrée (3 en 7 jours par défaut).
6.2 ALERTE (alertes)
Signalement pour un responsable.
6.3 LITIGE (litiges)

7. Module Payment
7.1 PAIEMENT (paiements)
Aucune suppression ni modification libre : tout passe par des transitions autorisées côté serveur.
7.2 CONFIRMATION_PAIEMENT (confirmations_paiement)
7.3 ECRITURE (ecritures)
Journal d'écritures, en ajout seul.
Aucun UPDATE ni DELETE : droits SQL retirés au rôle applicatif, ou déclencheur qui refuse.
7.4 EVENEMENT_PSP (evenements_psp)
Trace de chaque webhook reçu du simulateur.

8. Configuration : PARAMETRE (parametres)
Table technique, hors MCD. Les délais du cahier sont paramétrables ici.
Clés initiales proposées : delai_litige_heures (72), recidive_max (3), recidive_jours (7), seuil_detection, otp_duree_minutes, otp_tentatives_max, tolerance_webhook_secondes, taille_max_fichier, retention_message_original_jours.

9. Contraintes globales et index
Index utiles : demandes (statut, type), offres (demande_id), missions (client_id) et (intervenant_id), messages (mission_id, date_envoi), detections (auteur_id, date_creation) pour la récidive, paiements (mission_id) et (statut), ecritures (paiement_id).

10. Traçabilité cahier vers modèle

11. Données personnelles (loi togolaise n° 2019-014)
Le consentement est tracé par politique_acceptee_le. Les durées sont des propositions à valider.

12. Hypothèses et questions au formateur
À décider en ADR : JSONB contre tables liées, FICHIER à trois clés contre polymorphisme, dénormalisation de MISSION.

13. Tables techniques de Laravel, hors modèle
migrations, personal_access_tokens (Sanctum), password_reset_tokens, ainsi que sessions, cache, cache_locks, jobs, job_batches et failed_jobs. Les sessions, le cache et la file utilisent Redis dans ce projet : les migrations par défaut peuvent créer ces tables sans qu'elles servent, à retirer ou à laisser selon votre ADR. La migration par défaut de users est à remplacer par celle de utilisateurs.

Suite
Écrire les migrations dans l'ordre : utilisateurs, profils_intervenant, codes_otp, demandes, lignes_course, offres, missions, etapes_mission, fichiers, messages, paiements, confirmations_paiement, ecritures, evenements_psp, alertes, detections, litiges, parametres.
Ajouter les CHECK et les index partiels en SQL brut dans les migrations.
Écrire les seeders de démonstration : 1 client, 2 intervenants (un validé), 1 responsable, 1 administrateur.
Déposer MCD, MLD et ce dictionnaire dans docs/conception/ et commiter.
