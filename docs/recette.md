# Cahier de recette

Une ligne par scénario vérifié.

| Date | Scénario | Attendu | Obtenu | Preuve |
|---|---|---|---|---|
| 2026-11-28 | Push direct sur main refusé | GitHub refuse le push | `! [remote rejected] … (protected branch hook declined)`, « Changes must be made through a pull request » | Commande `git push origin <commit>:main`, main distante inchangée |
