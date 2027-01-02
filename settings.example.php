<?php
//========================================================================
// LES RÉGLAGES DU VOLONTAIRE
//========================================================================
// Pour changer une valeur : copier ce fichier sous le nom settings.php, puis modifier la copie.
// La copie reste sur votre ordinateur : elle n'est ni publiée sur GitHub, ni comptée dans les empreintes.
// Sans copie, ce sont les valeurs ci-dessous qui servent.

return array(
	// VOTRE LOGICIEL D'INTELLIGENCE ARTIFICIELLE : LM Studio, ou un autre qui suit la même API (Ollama, llama.cpp...)
	'ai_url' => 'http://127.0.0.1:1234/v1',
	'ai_key' => '',             // seulement si votre logiciel demande une clé
	'text_model' => '',         // le modèle qui écrit. Vide : le premier trouvé
	'embedding_model' => '',    // le modèle qui change un texte en nombres. Vide : le premier dont le nom contient « embed »
	'ai_timeout' => 600,        // secondes laissées au modèle pour une réponse
	'max_tokens' => 8000,       // longueur maximale d'une réponse, réflexion du modèle comprise
	'attempts' => 2,            // essais par travail, quand la réponse du modèle ne passe pas le contrôle

	// VOTATION, qui donne les travaux. Vide : aucun travail n'est demandé, seule la page d'essai fonctionne
	'votation_url' => '',
	'agent_uuid' => '',         // le numéro de votre serveur, donné par Votation
	'private_key' => __DIR__.'/votation-secrets/vas_private.key', // créée par : php vas_worker.php keys
	'pause' => 20,              // secondes d'attente quand il n'y a pas de travail

	// LES TRAVAUX QUE VOUS ACCEPTEZ. Effacer une ligne pour refuser ce travail (la liste complète est dans vas_jobs.php)
	'job_types' => array(
		'embedding',
		'comparing',
		'asking',
		'translating',
		'summarizing',
		'writing',
		'sorting',
		'questioning',
	),

	// LES NOMS SOUS LESQUELS LA PAGE D'ESSAI S'OUVRE. Une page ouverte sous un autre nom est refusée
	'page_hosts' => array('127.0.0.1', 'localhost'),
);
