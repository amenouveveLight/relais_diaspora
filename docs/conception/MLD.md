# Modèle Logique de Données (MLD) - Relais Diaspora

## Tables et colonnes

### UTILISATEURS (utilisateurs)
- id_utilisateur (PK)
- nom (VARCHAR 100, NN)
- pseudonyme (VARCHAR 40, NN, UQ)
- email (VARCHAR 255, NN, UQ)
- telephone (VARCHAR 30, NN)
- mot_de_passe (VARCHAR 255, NN)
- role (VARCHAR 20, NN, CHECK IN ('CLIENT','INTERVENANT','RESPONSABLE','ADMINISTRATEUR'))
- statut (VARCHAR 20, NN, DEFAULT 'ACTIF', CHECK IN ('ACTIF','EN_ATTENTE','RESTREINT','SUPPRIME'))
- politique_acceptee_le (TIMESTAMPTZ, NN)
- supprime_le (TIMESTAMPTZ, NULL)
- date_creation (TIMESTAMPTZ, NN, DEFAULT NOW())

### PROFILS_INTERVENANT (profils_intervenant)
- id_profil (PK)
- utilisateur_id (FK vers utilisateurs.id_utilisateur, NN, UQ)
- type_intervenant (VARCHAR 20, NN, CHECK IN ('LIVREUR','PRESTATAIRE','GARDIEN'))
- statut_validation (VARCHAR 20, NN, DEFAULT 'EN_ATTENTE', CHECK IN ('EN_ATTENTE','VALIDE','REFUSE'))
- valide_le (TIMESTAMPTZ, NULL)
- date_creation (TIMESTAMPTZ, NN, DEFAULT NOW())

### CODES_OTP (codes_otp)
- id_code (PK)
- utilisateur_id (FK vers utilisateurs.id_utilisateur, NN)
- code (VARCHAR 6, NN)
- finalite (VARCHAR 20, NN, CHECK IN ('CONNEXION','CONFIRMATION_PAIEMENT'))
- utilise (BOOLEAN, NN, DEFAULT FALSE)
- expire_le (TIMESTAMPTZ, NN)
- cree_le (TIMESTAMPTZ, NN, DEFAULT NOW())

### DEMANDES (demandes)
- id_demande (PK)
- demandeur_id (FK vers utilisateurs.id_utilisateur, NN)
- type (VARCHAR 20, NN, CHECK IN ('COURSE','SERVICE','MAISON','CONSTRUCTION'))
- titre (VARCHAR 150, NN)
- description (TEXT, NN)
- lieu (VARCHAR 255, NN)
- budget_max (BIGINT, NULL, CHECK > 0)
- delai_souhaite (DATE, NULL)
- details (JSONB, NULL)
- adresse_precise (TEXT, NULL)
- statut (VARCHAR 20, NN, DEFAULT 'PUBLIEE', CHECK IN ('PUBLIEE','ATTRIBUEE','ANNULEE'))
- date_creation (TIMESTAMPTZ, NN, DEFAULT NOW())

Index : (statut, type), (demandeur_id)

### LIGNES_COURSE (lignes_course)
- id_ligne (PK)
- demande_id (FK vers demandes.id_demande, NN)
- libelle (VARCHAR 150, NN)
- quantite (INTEGER, NN, CHECK > 0)
- prix_max (BIGINT, NULL, CHECK > 0)

Index : (demande_id)

### OFFRES (offres)
- id_offre (PK)
- demande_id (FK vers demandes.id_demande, NN)
- intervenant_id (FK vers utilisateurs.id_utilisateur, NN)
- proposition (TEXT, NN)
- montant (BIGINT, NN, CHECK > 0)
- delai_jours (INTEGER, NN, CHECK > 0)
- statut (VARCHAR 20, NN, DEFAULT 'EN_ATTENTE', CHECK IN ('EN_ATTENTE','RETENUE','REFUSEE','RETIREE'))
- date_creation (TIMESTAMPTZ, NN, DEFAULT NOW())

Contrainte UQ : (demande_id, intervenant_id)
Index partiel UQ : (demande_id) WHERE statut = 'RETENUE'
Index : (intervenant_id)

### MISSIONS (missions)
- id_mission (PK)
- demande_id (FK vers demandes.id_demande, NN, UQ)
- offre_id (FK vers offres.id_offre, NN, UQ)
- client_id (FK vers utilisateurs.id_utilisateur, NN)
- intervenant_id (FK vers utilisateurs.id_utilisateur, NN)
- statut (VARCHAR 20, NN, DEFAULT 'ATTRIBUEE', CHECK IN ('ATTRIBUEE','EN_COURS','PREUVE_DEPOSEE','EN_ROUTE','LIVREE','CONFIRMEE','ANNULEE'))
- code_remise_hash (VARCHAR 255, NULL)
- code_remise_consomme_le (TIMESTAMPTZ, NULL)
- date_creation (TIMESTAMPTZ, NN, DEFAULT NOW())
- date_modification (TIMESTAMPTZ, NULL)
- date_debut (TIMESTAMPTZ, NULL)
- date_cloture (TIMESTAMPTZ, NULL)

Index : (client_id), (intervenant_id), (statut)

### ETAPES_MISSION (etapes_mission)
- id_etape (PK)
- mission_id (FK vers missions.id_mission, NN)
- acteur_id (FK vers utilisateurs.id_utilisateur, NN)
- statut (VARCHAR 20, NN, CHECK IN ('ATTRIBUEE','EN_COURS','PREUVE_DEPOSEE','EN_ROUTE','LIVREE','CONFIRMEE','ANNULEE'))
- description (TEXT, NULL)
- date_creation (TIMESTAMPTZ, NN, DEFAULT NOW())

Index : (mission_id, date_creation)

### FICHIERS (fichiers)
- id_fichier (PK)
- etape_id (FK vers etapes_mission.id_etape, NULL)
- offre_id (FK vers offres.id_offre, NULL)
- profil_id (FK vers profils_intervenant.id_profil, NULL)
- usage (VARCHAR 20, NN, CHECK IN ('PREUVE','DEVIS','PIECE','RECEPU'))
- type_mime (VARCHAR 100, NN)
- taille (INTEGER, NN, CHECK > 0)
- empreinte (VARCHAR 64, NN, UQ)
- nom_stockage (VARCHAR 255, NN)
- depose_par (FK vers utilisateurs.id_utilisateur, NN)
- date_depot (TIMESTAMPTZ, NN, DEFAULT NOW())

Contrainte CHECK : exactement une des trois FK est non nulle
Index : (etape_id, date_depot), (offre_id, date_depot), (profil_id, date_depot)

### MESSAGES (messages)
- id_message (PK)
- demande_id (FK vers demandes.id_demande, NN)
- auteur_id (FK vers utilisateurs.id_utilisateur, NN)
- texte (TEXT, NN)
- date_creation (TIMESTAMPTZ, NN, DEFAULT NOW())

Index : (demande_id, date_creation)

### DETECTIONS (detections)
- id_detection (PK)
- utilisateur_id (FK vers utilisateurs.id_utilisateur, NN)
- type_contenu (VARCHAR 50, NN)
- contenu_id (BIGINT, NULL)
- type_detection (VARCHAR 50, NN)
- score (INTEGER, NN)
- texte_original (TEXT, NN)
- texte_normalise (TEXT, NN)
- detections (JSONB, NN)
- decision (VARCHAR 50, NN)
- moderator_decision (VARCHAR 50, NULL)
- date_detection (TIMESTAMPTZ, NN, DEFAULT NOW())

Index : (utilisateur_id, date_detection), (type_detection), (decision)

### RECIDIVES_UTILISATEURS (recidives_utilisateurs)
- id_recedive (PK)
- utilisateur_id (FK vers utilisateurs.id_utilisateur, NN, UQ)
- compteur_detections (INTEGER, NN, DEFAULT 0)
- derniere_detection (TIMESTAMPTZ, NULL)
- restreint (BOOLEAN, NN, DEFAULT FALSE)
- date_restriction (TIMESTAMPTZ, NULL)
- restreint_par (FK vers utilisateurs.id_utilisateur, NULL)

Index : (restreint)

### PAIEMENTS (paiements)
- id_paiement (PK)
- mission_id (FK vers missions.id_mission, NN)
- client_id (FK vers utilisateurs.id_utilisateur, NN)
- statut (VARCHAR 20, NN, DEFAULT 'INITIE', CHECK IN ('INITIE','ATTENTE_FONDS','SEQUESTRE','VERSEMENT_ENVOYE','ATTENTE_CONFIRMATION','CLOTURE','LITIGE','REMBOURSE','ECHEC'))
- montant_fcfa (INTEGER, NN, CHECK > 0)
- cle_idempotence (VARCHAR 255, NN, UQ)
- psp_transaction_id (VARCHAR 255, NULL)
- initie_le (TIMESTAMPTZ, NN, DEFAULT NOW())
- versement_envoye_le (TIMESTAMPTZ, NULL)
- cloture_le (TIMESTAMPTZ, NULL)

Index : (mission_id), (client_id), (statut), (cle_idempotence)

### CONFIRMATIONS_PAIEMENT (confirmations_paiement)
- id_confirmation (PK)
- paiement_id (FK vers paiements.id_paiement, NN)
- role (VARCHAR 20, NN, CHECK IN ('CLIENT','INTERVENANT'))
- confirme_le (TIMESTAMPTZ, NN, DEFAULT NOW())

Contrainte UQ : (paiement_id, role)
Index : (paiement_id)

### ECRITURES (ecritures)
- id_ecriture (PK)
- paiement_id (FK vers paiements.id_paiement, NN)
- type (VARCHAR 20, NN, CHECK IN ('BLOCAGE','LIBERATION','REMBOURSEMENT'))
- montant_fcfa (INTEGER, NN, CHECK > 0)
- description (TEXT, NULL)
- cree_le (TIMESTAMPTZ, NN, DEFAULT NOW())

Index : (paiement_id), (type)

Trigger : Interdit UPDATE et DELETE (seules les insertions sont autorisées)

### EVENEMENTS_PSP (evenements_psp)
- id_evenement (PK)
- event_id (VARCHAR 255, NN, UQ)
- type_evenement (VARCHAR 50, NN)
- payload (JSONB, NN)
- recu_le (TIMESTAMPTZ, NN, DEFAULT NOW())

Index : (event_id), (type_evenement)

### LITIGES (litiges)
- id_litige (PK)
- paiement_id (FK vers paiements.id_paiement, NN)
- statut (VARCHAR 20, NN, DEFAULT 'OUVERT', CHECK IN ('OUVERT','RESOLU'))
- motif (TEXT, NULL)
- decide_par (FK vers utilisateurs.id_utilisateur, NULL)
- ouvert_le (TIMESTAMPTZ, NN, DEFAULT NOW())
- decide_le (TIMESTAMPTZ, NULL)

Index : (paiement_id), (statut)
Index partiel UQ : (paiement_id) WHERE statut = 'OUVERT'

### PARAMETRES (parametres)
- id_parametre (PK)
- cle (VARCHAR 100, NN, UQ)
- valeur (TEXT, NN)
- date_creation (TIMESTAMPTZ, NN, DEFAULT NOW())
- date_modification (TIMESTAMPTZ, NN, DEFAULT NOW())

Index : (cle)

Clés initiales :
- delai_litige_heures = 72
- recidive_max = 3
- recidive_jours = 7
- seuil_detection = 50
- otp_duree_minutes = 10
- otp_tentatives_max = 3
- tolerance_webhook_secondes = 300
- taille_max_fichier = 10485760
- retention_message_original_jours = 90
