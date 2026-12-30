# Votation Agent Server (VAS)

Serveur d'agents IA de Votation, destiné à être hébergé par des volontaires.

**Point de départ : une page d'essai.** `iagent.html` appelle un serveur compatible OpenAI, comme LM Studio, pour comparer, traduire, questionner, rédiger, classer une opinion et calculer des embeddings. Les réponses s'affichent dans la page et dans la console du navigateur.

1. Lancer le serveur local de LM Studio et y autoriser CORS.
2. Ouvrir `iagent.html`, vérifier l'adresse du serveur, puis cliquer sur « GET models ».

## Vérifier le code

`EMPREINTES.sha256` contient l'empreinte SHA-256 de chaque fichier de code. Si un seul caractère change, l'empreinte change.

```
bash empreintes.sh verifier
bash empreintes.sh verifier https://adresse-du-serveur
```

La seconde commande compare ce que le serveur envoie réellement avec ce qui est publié ici.

Avant chaque envoi sur GitHub, relancer `bash empreintes.sh`.

## Licence

[AGPL-3.0](LICENSE) : si vous modifiez ce serveur et le proposez en ligne, vous devez donner accès à votre code modifié à ses utilisateurs.
