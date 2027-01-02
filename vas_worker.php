<?php
//========================================================================
// LE TRAVAILLEUR : il va chercher un travail chez Votation, le fait, puis rend la réponse
//========================================================================
//   php vas_worker.php keys    une seule fois : crée vos deux clés et affiche la clé publique, à donner à Votation
//   php vas_worker.php once    fait un seul travail, puis s'arrête
//   php vas_worker.php         travaille jusqu'à ce qu'on l'arrête (Ctrl+C)
//
// C'est toujours votre ordinateur qui appelle Votation, jamais l'inverse : rien à ouvrir sur votre box.
// Deux appels seulement, signés par votre clé privée, qui ne quitte pas votre ordinateur :
//   POST {votation_url}/take   {"job_types": [...]}                        réponse : 204 rien à faire, ou 200 {"uuid", "job_type", "input"}
//   POST {votation_url}/give   {"uuid", "output", "model"} ou {"uuid", "error"}
// Rien n'est enregistré : l'écran montre le genre de travail et sa durée, jamais les textes.

if (PHP_SAPI != 'cli') exit; // jamais depuis un navigateur
require __DIR__.'/vas_jobs.php';
$settings = vas_settings();
$order = $argv[1] ?? '';

if ($order == 'keys') exit(create_keys($settings['private_key']));
if (!in_array($order, array('', 'once'), true)) exit("Ordre inconnu. Les ordres possibles sont écrits au début de ce fichier.\n");

if (($settings['votation_url'] == '') || ($settings['agent_uuid'] == '')) exit("Remplissez votation_url et agent_uuid dans settings.php.\n");
$is_local = in_array(parse_url($settings['votation_url'], PHP_URL_HOST), array('127.0.0.1', 'localhost'), true);
if (!$is_local && !str_starts_with($settings['votation_url'], 'https://')) exit("votation_url doit commencer par https://\n");
$private_key = is_readable($settings['private_key']) ? (string) base64_decode(trim(file_get_contents($settings['private_key'])), true) : '';
if (strlen($private_key) != SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) exit("Clé privée absente ou abîmée. Lancez : php vas_worker.php keys\n");

do {
	$worked = work_once($settings, $private_key);
	if (!$worked && ($order == '')) sleep($settings['pause']);
} while ($order == '');

// UN TRAVAIL. Renvoie false s'il n'y avait rien à faire ou si Votation n'a pas répondu
function work_once(array $settings, string $private_key): bool
{
	list($code, $job) = call_votation('/take', array('job_types' => $settings['job_types']), $settings, $private_key);
	if ($code == 204) return false;
	if (($code != 200) || !is_string($job['uuid'] ?? null) || !is_string($job['job_type'] ?? null) || !is_array($job['input'] ?? null)) {
		say('Votation : réponse '.$code.' '.(is_string($job['error'] ?? null) ? $job['error'] : ''));
		return false;
	}

	$start = microtime(true);
	try { $result = do_job($job['job_type'], $job['input'], $settings); }
	catch (JobError $error) { $result = array('error' => $error->getMessage()); } // Votation pourra confier ce travail à un autre
	say($job['job_type'].' : '.($result['error'] ?? 'fait').', '.round(microtime(true) - $start, 1).' s');

	// La réponse a pu demander plusieurs minutes de calcul : on insiste un peu avant de la perdre
	for ($attempt = 1; $attempt <= 3; $attempt++) {
		list($code) = call_votation('/give', array('uuid' => $job['uuid']) + $result, $settings, $private_key);
		if (($code >= 200) && ($code < 500)) break;
		sleep(5 * $attempt);
	}
	if ($code != 200) say('Votation n\'a pas pris la réponse : '.$code);
	// Logiciel arrêté : attendre, au lieu de prendre tous les travaux pour les rendre en erreur
	return !str_starts_with($result['error'] ?? '', 'ai_') && !str_starts_with($result['error'] ?? '', 'no_');
}

// UN APPEL SIGNÉ. Le jeton (JWT, signature Ed25519) dit qui appelle, et ne vaut qu'une minute, pour cette adresse et ce contenu
function call_votation(string $route, array $content, array $settings, string $private_key): array
{
	$url = rtrim($settings['votation_url'], '/').$route;
	$header = array('typ' => 'JWT', 'alg' => 'EdDSA');
	$payload = array('iss' => $settings['agent_uuid'], 'aud' => $url, 'iat' => time(), 'exp' => time() + 60, 'content' => hash('sha256', to_json($content)));
	$signed_part = base64url(to_json($header)).'.'.base64url(to_json($payload));
	$token = $signed_part.'.'.base64url(sodium_crypto_sign_detached($signed_part, $private_key));
	return http_call($url, $content, array('Authorization: Bearer '.$token), 30);
}

function base64url(string $text): string { return rtrim(strtr(base64_encode($text), '+/', '-_'), '='); }

function say(string $text): void { echo date('H:i:s').'  '.$text."\n"; }

// LES DEUX CLÉS. La privée reste ici et signe ; la publique permet à Votation de vérifier la signature, pas de l'imiter
function create_keys(string $file): string
{
	if (file_exists($file)) return "Une clé existe déjà : $file\nPour en changer, déplacez ce fichier, puis recommencez.\n";
	if (!is_dir(dirname($file)) && !mkdir(dirname($file), 0700, true)) return "Impossible de créer le dossier ".dirname($file)."\n";
	$keys = sodium_crypto_sign_keypair();
	umask(0077); // fichier lisible par vous seul
	if (!file_put_contents($file, base64_encode(sodium_crypto_sign_secretkey($keys)))) return "Impossible d'écrire $file\n";
	return "Clé privée enregistrée dans $file : ne la donnez à personne.\nClé publique, à donner à Votation :\n".base64_encode(sodium_crypto_sign_publickey($keys))."\n";
}
