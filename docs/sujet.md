# Sujet : CyberSécurité, gestion des accès et des habilitations

Source : `Cybersecu-AP2.pdf` (non versionné). Pas de grille de notation fournie.


> **CyberSécurité – Gestion des accès et des habilitations**
> Ce projet s'inscrit dans le cadre de la cybersécurité ainsi que dans celui de l'épreuve E5 du BTS SIO.
> Il doit être réalisé en groupe de deux ou trois étudiants maximum.
> Chaque groupe passera à l'oral, présentera une démonstration de son application et un diaporama expliquant la démarche et les choix techniques retenus.
>
> Votre mission est de créer une application Symfony sécurisée permettant :
> - Aux utilisateurs de s'inscrire et de se connecter. Les informations demandées sont : nom, prénom, adresse, ville et code postal. Les saisies doivent être validées avant l'insertion dans la base de données à l'aide des Validation Constraints Reference de Symfony.
> - Le mot de passe doit respecter l'ensemble des critères de sécurité préconisés (longueur minimale, complexité, non-compromission (NotCompromisedPassword), etc.).
> - L'utilisateur doit pouvoir modifier son mot de passe, sans pouvoir réutiliser un ancien mot de passe.
> - Le système de connexion doit être protégé contre les attaques par force brute.
> - L'administrateur doit pouvoir gérer les comptes, rôles et habilitations : il pourra ajouter, modifier, supprimer ou suspendre des utilisateurs. La liste des utilisateurs devra également permettre d'afficher l'historique complet des connexions (dates et heures).
> - L'application doit être hébergée sur GitHub et conçue de manière à pouvoir être réutilisée comme base pour de nouveaux projets.
> - Soumettre chaque modification à une pull request afin de faire vérifier le code avant son intégration dans la branche principale.
> - Déployer automatiquement le code sur une machine de test après chaque fusion dans la branche principale, à l'aide de GitHub Actions.


