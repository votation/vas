# Votation Agent Server (VAS)

Le serveur des volontaires qui prêtent une intelligence artificielle à Votation. Il reçoit des textes à comparer, traduire, résumer ou classer, les confie au modèle qui tourne sur votre ordinateur, contrôle la réponse, puis la rend.

**Où en est-il ?** La page d'essai et les huit travaux fonctionnent sur votre ordinateur. Le programme qui va chercher le travail est écrit et essayé avec un faux Votation : le vrai ne distribue pas encore de travaux.

## Ce qu'il faut

- Un logiciel qui fait tourner un modèle chez vous et suit l'API d'OpenAI : [LM Studio](https://lmstudio.ai), Ollama, llama.cpp…
- Un modèle qui écrit, de 7 milliards de paramètres ou plus : les plus petits se trompent souvent. Pour le travail `embedding`, il faut aussi un modèle d'« embedding ».
- PHP 8.1 ou plus récent, avec les extensions `curl`, `mbstring` et `sodium`. Aucune autre bibliothèque.

## Essayer

1. Dans LM Studio, charger un modèle et démarrer le serveur local.
2. Dans ce dossier : `php -S 127.0.0.1:8090 vas_json.php`
3. Ouvrir http://127.0.0.1:8090, puis essayer chaque travail.

Pour changer un réglage, copier `settings.example.php` sous le nom `settings.php` et modifier la copie.

## Travailler pour Votation (pas encore ouvert)

1. `php vas_worker.php keys` crée vos deux clés et affiche la clé publique, à donner à Votation. La clé privée ne quitte pas votre ordinateur.
2. Remplir `votation_url` et `agent_uuid` dans `settings.php`.
3. `php vas_worker.php` va chercher les travaux, un par un. Ctrl+C l'arrête.

C'est toujours votre ordinateur qui appelle Votation : il n'y a rien à ouvrir sur votre box.

## Ce que ce serveur fait des textes

- Il n'enregistre rien. L'écran montre le genre de travail et sa durée, jamais les textes.
- Il refuse toute donnée qui n'est pas prévue pour le travail, par exemple le numéro d'un citoyen.
- Aucun bulletin de vote ne passe par lui.
- Votre logiciel d'intelligence artificielle, lui, peut garder un journal : vérifiez ses réglages.

## Les fichiers

| Fichier | Rôle |
| --- | --- |
| `vas_jobs.php` | les huit travaux : données attendues, consigne, forme de la réponse, contrôle |
| `vas_worker.php` | va chercher un travail chez Votation et rend la réponse |
| `vas_json.php` | l'API de la page d'essai, pour cet ordinateur seulement |
| `index.html`, `vas.js`, `vas.css` | la page d'essai |
| `settings.example.php` | les réglages et leur explication |
| `essais/` | les essais automatiques : `php essais/essayer.php` |
| `iagent.html` | les tout premiers essais, gardés pour mémoire |

## Vérifier le code

`EMPREINTES.sha256` contient l'empreinte SHA-256 de chaque fichier de code. Si un seul caractère change, l'empreinte change.

```
bash empreintes.sh verifier
```

Avant chaque envoi sur GitHub, relancer `bash empreintes.sh`.

## Licence

[AGPL-3.0](LICENSE) : si vous modifiez ce serveur et le proposez en ligne, vous devez donner accès à votre code modifié à ses utilisateurs.
