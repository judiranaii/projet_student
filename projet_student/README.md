# Gestion Etudiant

Site PHP (PDO + MySQL) de gestion d'étudiants, accessible **uniquement à l'administrateur**.

# Lancement
5. Ouvrir `http://localhost/projet_student/`.

## Compte administrateur 
| judiranaivoson@gmail.com | judi1234 |

## Départements et parcours

| Département | Parcours |
|-------------|----------|
| Informatique | Génie logiciel, Réseaux et cybersécurité |
| Gestion | Marketing, Finance |
| Droit | Droit privé, Droit public |
| Nurse | Infirmière générale, Sage-femme |
| Communication | Journalisme |

## Structure du projet

```
projet_student/
├── index.php              Page de connexion
├── logout.php             Déconnexion
├── database.sql           Création de la base, des tables 
├── README.md              Ce fichier
│
├── config/
│   └── database.php       Connexion PDO (port 3306)
│
├── includes/
│   ├── header.php         Menu latéral, barre du haut, menu du profil
│   ├── footer.php         Pied de page + petit JavaScript du menu
│   ├── verifier.php       Session + blocage des visiteurs non connectés
│   ├── formulaire.php     Champs du formulaire (partagés par ajouter et modifier)
│   ├── listes.php         Niveaux et centres d'intérêt
│   └── fonctions.php      Fonctions : validation, matricule, photo...
│
├── views/
│   ├── accueil.php        Tableau de bord
│   ├── liste.php          Liste des étudiants (recherche, filtre, pagination)
│   ├── ajouter.php        Ajouter un étudiant
│   ├── detail.php         Détails d'un étudiant
│   ├── modifier.php       Modifier un étudiant
│   ├── supprimer.php      Envoie un étudiant dans la corbeille
│   ├── corbeille.php      Restaurer / supprimer définitivement
│   ├── departements.php   Insérer, modifier, supprimer et lister les départements
│   ├── export.php         Export de la liste en PDF
│   └── compte.php         Gérer mon compte (e-mail, mot de passe)
│
├── assets/
│   ├── style.css          Design bleu (palette de 7 couleurs)
│   ├── icons/             Icônes du site (fichiers .svg)
│   └── sweetalert/        Fenêtres d'alerte
│
└── uploads/               Photos des étudiants (+ .htaccess de sécurité)
```

## Icônes
Pour utiliser vos icônes **Flaticon** (https://www.flaticon.com/) 

## Pistes d'amélioration

- Photos de profil dans l'export PDF
- Choix du nombre d'étudiants par page
- Journal des actions de l'administrateur
