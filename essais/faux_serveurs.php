<?php
//========================================================================
// DEUX FAUX SERVEURS, pour les essais seulement : une fausse intelligence artificielle et un faux Votation
//========================================================================
// Lancé par essayer.php. Le faux Votation montre aussi ce que le vrai devra vérifier avant de donner un travail.
// Le dossier donné par la variable VAS_ESSAIS contient : jobs.json (les travaux à donner), answers.json (ce que répondra
// la fausse IA, une réponse par demande), public.key (la clé du volontaire) et given.json (ce qu'il a rendu).

$folder = getenv('VAS_ESSAIS');
$path = $_SERVER['REQUEST_URI'];
$body = file_get_contents('php://input');
$read = fn($name) => json_decode((string) @file_get_contents("$folder/$name"), true) ?? array();
$write = fn($name, $content) => file_put_contents("$folder/$name", json_encode($content));
$reply = function (int $code, array $content = array()) { http_response_code($code); if ($code != 204) echo json_encode($content); exit; };

// LA FAUSSE INTELLIGENCE ARTIFICIELLE
if ($path == '/v1/models') $reply(200, array('data' => array(array('id' => 'faux-embed'), array('id' => 'faux-modele'))));
if ($path == '/v1/embeddings') $reply(200, array('data' => array(array('embedding' => array(0.1, 0.2, 0.3)))));
if ($path == '/v1/chat/completions') {
	$write('question.json', json_decode($body, true));
	$answers = $read('answers.json');
	$answer = array_shift($answers);
	$write('answers.json', $answers);
	$reply(200, array('choices' => array(array('finish_reason' => 'stop', 'message' => array('content' => is_string($answer) ? $answer : json_encode($answer))))));
}

// LE FAUX VOTATION : d'abord la signature, puis l'adresse, l'heure et le contenu
$decode = fn($text) => (string) base64_decode(strtr($text, '-_', '+/'));
$parts = explode('.', substr($_SERVER['HTTP_AUTHORIZATION'] ?? '', strlen('Bearer ')));
if (count($parts) != 3) $reply(401, array('error' => 'no_token'));
$public_key = base64_decode(file_get_contents("$folder/public.key"));
$signature = $decode($parts[2]);
if ((strlen($signature) != SODIUM_CRYPTO_SIGN_BYTES) || !sodium_crypto_sign_verify_detached($signature, $parts[0].'.'.$parts[1], $public_key)) $reply(401, array('error' => 'invalid_signature'));
$token = json_decode($decode($parts[1]), true);
if ($token['aud'] != 'http://'.$_SERVER['HTTP_HOST'].$path) $reply(401, array('error' => 'invalid_address'));
if (abs($token['exp'] - time()) > 60) $reply(401, array('error' => 'expired'));
if ($token['content'] != hash('sha256', $body)) $reply(401, array('error' => 'content_changed'));

if ($path == '/take') {
	$jobs = $read('jobs.json');
	$job = array_shift($jobs);
	$write('jobs.json', $jobs);
	$job ? $reply(200, $job) : $reply(204);
}
if ($path == '/give') { $write('given.json', array_merge($read('given.json'), array(json_decode($body, true)))); $reply(200); }
$reply(404);
