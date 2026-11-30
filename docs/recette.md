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
| 2026-11-28 | Console : mot de passe faible (`abc`) | Échec, critères listés, aucun compte | Code retour 1 ; 5 critères affichés (12 caractères, majuscule, chiffre, spécial, fuite connue) ; 0 utilisateur | `printf … \| app:create-admin`, `SELECT COUNT(*) FROM user` |
| 2026-11-28 | Console : mot de passe valide | Admin créé, connexion possible | « Le compte administrateur a été créé. » ; rôle `["ROLE_ADMIN"]` ; POST /login : 302 vers / ; GET /mod puis /admin/utilisateurs : 200 | `app:create-admin` (réponses en entrée standard), curl |
| 2026-11-28 | Rôles : admin sur /mod | 200 | 200 | curl -b |
| 2026-11-28 | Rôles : utilisateur simple sur /mod | 403 | 403 | curl -b |
| 2026-11-28 | Rôles : utilisateur simple sur /admin/utilisateurs | 403 | 403 | curl -b |
| 2026-11-28 | Rôles : utilisateur simple, POST suppression avec jeton | 403, compte conservé | 403 ; `SELECT COUNT(*)` du compte = 1 | curl -X POST, `dbal:run-sql` |
| 2026-11-28 | Rôles : anonyme sur /admin/utilisateurs | 302 vers /login | 302 vers /login | `curl -w "%{http_code} %{redirect_url}"` |
| 2026-11-28 | Rôles : modérateur sur /admin/utilisateurs | 403 | 403 (l'URL `/admin` seule renvoie 404 car aucune route n'existe) | curl -b |
| 2026-11-28 | Liste admin | 200, triée par inscription, email, nom, prénom, rôle, état, date, connexions | 200 ; colonnes présentes ; date `28-11-2026` ; compteur de connexions affiché | curl GET /admin/utilisateurs |
| 2026-11-28 | Ajout d'un compte Modérateur | Compte listé « Modérateur » | 302 vers la liste ; ligne « Modérateur » ; ce compte : GET /mod 200, GET /admin/utilisateurs 403 | curl POST /admin/utilisateurs/nouveau |
| 2026-11-28 | Modification : rôle utilisateur vers modérateur | Accès à /mod | 302 vers la liste ; la session est fermée (302 vers /login), après reconnexion GET /mod : 200 | curl POST …/modifier, puis POST /login |
| 2026-11-28 | Modification : code postal « 6200 » | Erreur, compte inchangé | 422, « Le code postal doit contenir 5 chiffres. » ; code postal en base = 62000 | curl POST …/modifier, `SELECT` |
| 2026-11-28 | Suspension avec jeton | Statut « Suspendu », connexion refusée | 302 vers la liste ; « Suspendu » ; POST /login : « Compte suspendu » | curl POST …/suspendre, curl -L POST /login |
| 2026-11-28 | Réactivation | Connexion possible | 302 vers la liste ; POST /login : 302 vers / | curl POST …/suspendre, curl POST /login |
| 2026-11-28 | Suspension sans jeton | Compte inchangé | 302 vers la liste ; `est_suspendu` inchangé ; « Jeton de sécurité invalide, action annulée. » | curl -X POST, `SELECT` |
| 2026-11-28 | CSRF forgée : suspension avec faux jeton (session admin) | Refusée, compte inchangé | 302 ; « Jeton de sécurité invalide, action annulée. » ; `est_suspendu` inchangé | curl POST `_token=forged123`, `SELECT` |
| 2026-11-28 | Auto-suspension | Refusée avec message | Pas de bouton sur la ligne de l'admin ; POST avec faux jeton : refusé (jeton invalide), état 0. Message « Vous ne pouvez pas… » non observé (jeton valide impossible à obtenir sans bouton) | curl POST …/8/suspendre, `SELECT` |
| 2026-11-28 | Suppression avec jeton | Compte, connexions et historique supprimés | 302 ; avant : 1/1/1 (compte/connexion/historique), après : 0/0/0 ; absent de la liste | curl POST …/supprimer, `SELECT COUNT(*)` |
| 2026-11-28 | Suppression sans jeton et avec faux jeton | Compte conservé | 302 vers la liste ; compte toujours présent (COUNT = 1) | curl POST, `SELECT` |
| 2026-11-28 | Auto-suppression | Refusée | Pas de bouton ; POST avec faux jeton refusé ; compte admin conservé. Message d'auto-suppression non observé (même raison) | curl POST …/8/supprimer, `SELECT` |
| 2026-11-28 | Historique : connexion réussie / échouée | +1 avec IP 127.0.0.1 / +0 | Réussie : +1, IP 127.0.0.1 ; échouée : 3 puis 3 | `SELECT COUNT(*) FROM connexion` |
| 2026-11-28 | Page historique admin | Plus récente d'abord, format jj-mm-aaaa à hh:mm:ss | 5 lignes dans l'ordre décroissant, ex. `28-11-2026 à 19:55:44` ; IP 127.0.0.1 | curl GET …/connexions |
| 2026-11-28 | Historique : utilisateur simple | 403 | 403 | curl -b GET …/9/connexions |
| 2026-11-28 | XSS : ville `<script>alert(1)</script>` | Refusée par la validation | 422, « La ville ne peut contenir que des lettres, espaces, tirets et apostrophes. » ; ville en base inchangée | curl POST …/modifier, `SELECT` |
| 2026-11-28 | XSS : adresse `<b>x</b>` | Affichée échappée | Acceptée et enregistrée ; page de modification : `value="&lt;b&gt;x&lt;/b&gt;"` ; la liste n'affiche pas l'adresse | curl GET …/modifier, grep |
| 2026-11-28 | Admin qui se suspend ou se supprime lui-même avec un jeton valide | Action refusée avec un message | OK : message d'erreur, compte inchangé (boutons affichés temporairement sur sa propre ligne pour obtenir un vrai jeton, puis retirés) | Test pendant le développement, POST avec jeton valide |
