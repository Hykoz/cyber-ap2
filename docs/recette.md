# Cahier de recette

Une ligne par scénario vérifié.

| Date | Scénario | Attendu | Obtenu | Preuve |
|---|---|---|---|---|
| 2026-11-28 | Push direct sur main refusé | GitHub refuse le push | `! [remote rejected] … (protected branch hook declined)`, « Changes must be made through a pull request » | Commande `git push origin <commit>:main`, main distante inchangée |
| 2026-11-28 | Inscription valide | Redirection vers /login, 1 utilisateur, 1 ligne d'historique, mot de passe haché | 302 vers /login ; 1 utilisateur ; 1 ligne d'historique ; hash commençant par `$2y$13$` | curl POST /register puis `dbal:run-sql` SELECT |
| 2026-11-28 | Inscription avec nom vide | Erreur sous le champ nom | 422, « Le nom est obligatoire. » | curl POST /register |
| 2026-11-28 | Code postal « 6200 » | Erreur 5 chiffres | 422, « Le code postal doit contenir 5 chiffres. » | curl POST /register |
| 2026-11-28 | Code postal « 62A00 » | Erreur 5 chiffres | 422, « Le code postal doit contenir 5 chiffres. » | curl POST /register |
| 2026-11-28 | Email « baptiste@ » | Erreur d'email | 422, « L'email n'est pas valide. » | curl POST /register |
| 2026-11-28 | Email déjà utilisé | « Cet email est déjà utilisé. » | 422, « Cet email est déjà utilisé. » | curl POST /register |
| 2026-11-28 | Mots de passe différents | Erreur de confirmation | 422, « Les mots de passe ne correspondent pas. » | curl POST /register |
| 2026-11-28 | Nom de 500 caractères (POST direct) | Refusé, rien en base | 422, « Le nom ne doit pas dépasser 50 caractères. » ; aucun utilisateur ajouté | curl POST /register puis SELECT sur user |
| 2026-11-28 | Nom `<script>alert(1)</script>` | Refusé par la regex | 422, « Le nom ne peut contenir que des lettres, espaces, tirets et apostrophes. » | curl POST /register |
| 2026-11-28 | POST sans jeton CSRF | Refusé | 422, « Le jeton CSRF est invalide. » | curl POST /register sans `_token` |
| 2026-11-28 | POST avec mauvais jeton CSRF | Refusé | 422, « Le jeton CSRF est invalide. » | curl POST /register avec `_token=wrongtoken` |
| 2026-11-28 | Mot de passe « Abc1!def » | Erreur de longueur | 422, « Le mot de passe doit contenir au moins 12 caractères. » (et message de fuite de données) | curl POST /register |
| 2026-11-28 | Mot de passe « Abcdefghijk1 » | Erreur caractère spécial | 422, « Le mot de passe doit contenir au moins un caractère spécial. » (et message de fuite de données) | curl POST /register |
| 2026-11-28 | Mot de passe « Password123! » | Refusé car compromis | 422, « Ce mot de passe apparaît dans une fuite de données connue… » (accès Internet disponible, API répond 200) | curl POST /register |
| 2026-11-28 | Mot de passe « Ma-Ville62*Arras » | Accepté | 302 vers /login | curl POST /register |
| 2026-11-28 | Mot de passe stocké | Un hash, pas le texte clair | Colonne password = `$2y$13$…` | `dbal:run-sql "SELECT LEFT(password,10) FROM user"` |
| 2026-11-28 | Connexion correcte | 302 vers /, « Bonjour <prénom> » | 302 vers / ; « Bonjour Alice » sur la page d'accueil | curl POST /login puis GET / |
| 2026-11-28 | Mauvais mot de passe | « Identifiants invalides. » | 302 vers /login, « Identifiants invalides. » | curl POST /login |
| 2026-11-28 | Email inconnu | Même message que ci-dessus | 302 vers /login, « Identifiants invalides. » (identique) | curl POST /login |
| 2026-11-28 | Injection SQL `' OR '1'='1` en email | Même message générique | 302 vers /login, « Identifiants invalides. » | curl POST /login |
| 2026-11-28 | Connexion sans « se souvenir de moi » | Pas de cookie REMEMBERME | 0 cookie REMEMBERME dans le jar | curl -c puis grep REMEMBERME |
| 2026-11-28 | Connexion avec « se souvenir de moi » | Cookie présent, utilisateur reconnu avec ce seul cookie | 1 cookie REMEMBERME ; GET /profil avec ce seul cookie : 200, « Bonjour Alice » | curl -b (cookie REMEMBERME seul) |
| 2026-11-28 | Déconnexion | Session supprimée, /profil redirige vers /login | GET /logout 302 vers / ; GET /profil 302 vers /login | curl -b -c |
| 2026-11-28 | /profil sans être connecté | 302 vers /login | 302 vers /login | `curl -w "%{http_code} %{redirect_url}"` |
| 2026-11-28 | 5 mauvais mots de passe puis le bon au 6e essai | Message de limitation en français | 302 vers /login, « Trop de tentatives de connexion échouées, réessayez dans 15 minutes. » | 6 curl POST /login |
| 2026-11-28 | Identifiant de session à la connexion | PHPSESSID différent avant/après | Avant `56jp0j4g…`, après `9hjnd2l5…` | curl -c, lecture du cookie PHPSESSID |
| 2026-11-28 | Compte suspendu, mauvais mot de passe | « Identifiants invalides. » (sans « suspendu ») | « Identifiants invalides. » | `UPDATE user SET est_suspendu=1` puis curl POST /login |
| 2026-11-28 | Compte suspendu, bon mot de passe | « Compte suspendu » | « Compte suspendu » | curl POST /login |
| 2026-11-28 | Session ouverte puis compte suspendu en base, GET /profil | Redirection vers /login | OK : la 1re requête après la suspension redirige déjà vers /login (corrigé, l'état de suspension est lu sur l'utilisateur rechargé depuis la base) | curl GET /profil : 200 avant, 302 /login après |
| 2026-11-28 | Cookie REMEMBERME seul, compte suspendu | Non reconnu | GET /profil : 302 vers /login ; non reconnu | curl -b (cookie REMEMBERME seul) |
| 2026-11-28 | Changement : mot de passe actuel faux | Erreur | 422, « Le mot de passe actuel est incorrect. » | curl POST /profil/mot-de-passe |
| 2026-11-28 | Changement : nouveau = actuel | « Ce mot de passe a déjà été utilisé. » | 422, « Ce mot de passe a déjà été utilisé. » | curl POST /profil/mot-de-passe |
| 2026-11-28 | Changement : nouveau mot de passe faible | Erreur de validation | 422, « Le mot de passe doit contenir au moins 12 caractères. » | curl POST /profil/mot-de-passe |
| 2026-11-28 | Changement valide | Message flash, historique +1 | 302 vers /profil, « Votre mot de passe a été modifié. » ; historique 1 vers 2 | curl puis `SELECT COUNT(*) FROM historique_mot_de_passe` |
| 2026-11-28 | Deux changements valides puis réutilisation du premier | « déjà été utilisé » | 2e changement : historique 3 ; réutilisation du 1er et du 2e : 422, « Ce mot de passe a déjà été utilisé. » ; historique reste à 3 | curl POST /profil/mot-de-passe |
