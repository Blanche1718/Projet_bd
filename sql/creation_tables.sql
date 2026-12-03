CREATE TABLE Discipline (
    idD SERIAL PRIMARY KEY,
    nom VARCHAR(50) NOT NULL UNIQUE,
    description TEXT
);


CREATE TABLE Intervenant (
    idI SERIAL PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    telephone VARCHAR(20),
    specialite VARCHAR(100),
    date_naissance DATE NOT NULL,
    sexe CHAR(1) NOT NULL,
    adresse VARCHAR(255)
);


CREATE TABLE Lieu (
    idL SERIAL PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE,
    adresse VARCHAR(255) NOT NULL,
    capacite INT NOT NULL,
    CONSTRAINT chk_lieu_capacite CHECK (capacite > 0)
);


CREATE TABLE Adherent (
    idA SERIAL PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    date_naissance DATE NOT NULL,
    sexe CHAR(1) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    telephone VARCHAR(20),
    adresse VARCHAR(255),
    date_adhesion DATE NOT NULL DEFAULT CURRENT_DATE,
    CONSTRAINT chk_adherent_sexe CHECK (sexe IN ('M', 'F', 'A')),
    CONSTRAINT chk_adherent_naissance CHECK (date_naissance < date_adhesion)
);


CREATE TABLE TypeCompetition (
   idTypeCompet SERIAL PRIMARY KEY,
   libelle VARCHAR(100) NOT NULL UNIQUE
);


CREATE TABLE Competition (
   idCompet SERIAL PRIMARY KEY,
   nom VARCHAR(150) NOT NULL,
   date DATE NOT NULL,
   lieu VARCHAR(100) NOT NULL,
   nb_total_participants INT,
   max_score INT,
   idTypeCompet INT NOT NULL,
   CONSTRAINT fk_comp_type
       FOREIGN KEY (idTypeCompet)
       REFERENCES TypeCompetition(idTypeCompet)
       ON UPDATE CASCADE
       ON DELETE RESTRICT,
   CONSTRAINT uq_competition
       UNIQUE (nom, date)
);




CREATE TABLE Cours (
    idC SERIAL PRIMARY KEY,
    niveau VARCHAR(20) NOT NULL DEFAULT 'Debutant',
    jour INT NOT NULL,
    heure_debut TIME NOT NULL,
    heure_fin TIME NOT NULL,
    idD INT NOT NULL,
    idI INT NOT NULL,
    idL INT NOT NULL,
    CONSTRAINT fk_cours_discipline FOREIGN KEY (idD) 
        REFERENCES Discipline(idD) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_cours_intervenant FOREIGN KEY (idI) 
        REFERENCES Intervenant(idI) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_cours_lieu FOREIGN KEY (idL) 
        REFERENCES Lieu(idL) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_cours_jour CHECK (jour BETWEEN 1 AND 7),
    CONSTRAINT chk_cours_heures CHECK (heure_fin > heure_debut),
    CONSTRAINT chk_creneau_niveau CHECK (niveau IN ('Debutant', 'Moyen', 'Expert'))
);


CREATE TABLE Seance (
    idS SERIAL PRIMARY KEY,
    date DATE NOT NULL,
    idC INT NOT NULL,
    statut VARCHAR(20) NOT NULL DEFAULT 'Planifiee',
    CONSTRAINT chk_seance_statut CHECK (statut IN ('Planifiee', 'Effectuee', 'Annulee')),
    CONSTRAINT fk_seance_cours FOREIGN KEY (idC) 
        REFERENCES Cours(idC) ON UPDATE CASCADE ON DELETE CASCADE
    
);




CREATE TABLE InscriptionCours (
    idA INT NOT NULL,
    idC INT NOT NULL,
    date_inscription DATE NOT NULL DEFAULT CURRENT_DATE,
    PRIMARY KEY (idA, idC),
    CONSTRAINT fk_insc_adherent FOREIGN KEY (idA) 
        REFERENCES Adherent(idA) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_insc_cours FOREIGN KEY (idC) 
        REFERENCES Cours(idC) ON UPDATE CASCADE ON DELETE CASCADE
);


CREATE TABLE Presence (
    idA INT NOT NULL,
    idS INT NOT NULL,
    PRIMARY KEY (idA, idS),
    CONSTRAINT fk_pres_adherent FOREIGN KEY (idA) 
        REFERENCES Adherent(idA) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_pres_seance FOREIGN KEY (idS) 
        REFERENCES Seance(idS) ON UPDATE CASCADE ON DELETE CASCADE
);


CREATE TABLE ParticipationCompetition (
    idA INT NOT NULL,
    idCompet INT NOT NULL,
    temps INTERVAL,
    classement INT,
    score INT,
    PRIMARY KEY (idA, idCompet),
    CONSTRAINT fk_part_adherent FOREIGN KEY (idA) 
        REFERENCES Adherent(idA) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_part_competition FOREIGN KEY (idCompet) 
        REFERENCES Competition(idCompet) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_part_classement CHECK (classement > 0)


);
