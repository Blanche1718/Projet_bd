-- ============================================================================
-- SCRIPT D'INSERTION DE DONNEES DE TEST (asso_sport)
-- Ordre : Tables parentes -> Tables dépendantes
-- ============================================================================

-- 1. Discipline (3 lignes)
INSERT INTO Discipline (nom, description) VALUES
('Volley-ball', 'Sport collectif en salle opposant deux équipes de six joueurs séparées par un filet.'),
('Natation', 'Pratique sportive en bassin comprenant nage libre, brasse, dos crawlé et papillon.'),
('Athlétisme', 'Ensemble de disciplines regroupant courses de vitesse, demi-fond, sauts et lancers.');

-- 2. Intervenant (3 lignes)
INSERT INTO Intervenant (nom, prenom, email, telephone, specialite, date_naissance, sexe, adresse) VALUES
('Moreau', 'Claire', 'claire.moreau@assosport.fr', '0612345601', 'Volley-ball', '1988-04-15', 'F', '12 Rue des Lilas, 59650 Villeneuve-d''Ascq'),
('Lefebvre', 'Thomas', 'thomas.lefebvre@assosport.fr', '0612345602', 'Natation', '1984-09-22', 'M', '45 Avenue de Flandre, 59000 Lille'),
('Benali', 'Karim', 'karim.benali@assosport.fr', '0612345603', 'Athlétisme', '1991-11-08', 'M', '8 Boulevard Victor Hugo, 59000 Lille');

-- 3. Lieu (3 lignes - capacite > 0)
INSERT INTO Lieu (nom, adresse, capacite) VALUES
('Gymnase Coubertin', '10 Rue Pierre de Coubertin, 59650 Villeneuve-d''Ascq', 120),
('Piscine Olympique', '25 Avenue du Lac, 59000 Lille', 80),
('Stade Universitaire', '3 Boulevard de l''Université, 59650 Villeneuve-d''Ascq', 300);

-- 4. Adherent (3 lignes - sexe IN ('M','F','A'), date_naissance < date_adhesion)
INSERT INTO Adherent (nom, prenom, date_naissance, sexe, email, telephone, adresse, date_adhesion) VALUES
('Dubois', 'Camille', '2003-05-14', 'F', 'camille.dubois@email.fr', '0781234501', '14 Rue Nationale, 59000 Lille', '2026-09-02'),
('Martin', 'Lucas', '2001-10-30', 'M', 'lucas.martin@email.fr', '0781234502', '22 Rue du Pont, 59650 Villeneuve-d''Ascq', '2026-09-05'),
('Rousseau', 'Sacha', '2004-02-19', 'A', 'sacha.rousseau@email.fr', '0781234503', '5 Allée des Chênes, 59650 Villeneuve-d''Ascq', '2026-09-10');

-- 5. TypeCompetition (3 lignes)
INSERT INTO TypeCompetition (libelle) VALUES
('Tournoi Régional'),
('Meeting Chronométré'),
('Championnat Universitaire');

-- 6. Competition (3 lignes - FK idTypeCompet)
INSERT INTO Competition (nom, date, lieu, nb_total_participants, max_score, idTypeCompet) VALUES
('Open de Volley des Hauts-de-France', '2026-11-15', 'Gymnase Coubertin', 48, 75, 1),
('Meeting d''Automne 100m Nage Libre', '2026-11-22', 'Piscine Olympique', 32, 100, 2),
('Cross Universitaire de Lille', '2026-12-06', 'Stade Universitaire', 95, 100, 3);

-- 7. Cours (3 lignes - niveau IN ('Debutant','Moyen','Expert'), jour 1..7, heure_fin > heure_debut)
INSERT INTO Cours (niveau, jour, heure_debut, heure_fin, idD, idI, idL) VALUES
('Moyen', 4, '18:00:00', '20:00:00', 1, 1, 1),
('Debutant', 2, '12:15:00', '13:45:00', 2, 2, 2),
('Expert', 6, '10:00:00', '12:00:00', 3, 3, 3);

-- 8. Seance (3 lignes - statut IN ('Planifiee','Effectuee','Annulee'))
INSERT INTO Seance (date, idC, statut) VALUES
('2026-11-19', 1, 'Effectuee'),
('2026-11-24', 2, 'Effectuee'),
('2026-12-12', 3, 'Planifiee');

-- 9. InscriptionCours (3 lignes - PK (idA, idC))
INSERT INTO InscriptionCours (idA, idC, date_inscription) VALUES
(1, 1, '2026-09-03'),
(2, 2, '2026-09-06'),
(3, 3, '2026-09-11');

-- 10. Presence (3 lignes - PK (idA, idS))
INSERT INTO Presence (idA, idS) VALUES
(1, 1),
(2, 1),
(2, 2);

-- 11. ParticipationCompetition (3 lignes - PK (idA, idCompet), classement > 0)
INSERT INTO ParticipationCompetition (idA, idCompet, temps, classement, score) VALUES
(1, 1, '01:12:30', 2, 68),
(2, 2, '00:00:58.42', 1, 95),
(3, 3, '00:34:15', 4, 82);