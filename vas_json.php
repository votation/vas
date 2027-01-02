<?php
//========================================================================
// L'API DE LA PAGE D'ESSAI (index.html), pour le volontaire seulement
//========================================================================
// Démarrer :  php -S 127.0.0.1:8090 vas_json.php   puis ouvrir http://127.0.0.1:8090
//   GET  /status   ce que le logiciel d'intelligence artificielle propose, et les réglages
//   POST /job      faire un travail tout de suite : {"job_type": "...", "input": {...}}
// 127.0.0.1 veut dire « cet ordinateur seulement » : personne d'autre ne peut ouvrir la page.

require __DIR__.'/vas_jobs.php';
set_time_limit(0); // un modèle peut réfléchir plusieurs minutes

function reply(int $code, array $content): never
{
	http_response_code($code);
	header('Content-Type: application/json; charset=utf-8');
	header('Cache-Control: no-store');
	exit(to_json($content));
}

$settings = vas_settings();
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Un autre site ouvert dans le même navigateur ne doit pas pouvoir faire travailler ce serveur
$host = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
if (!in_array($host, $settings['page_hosts'], true)) reply(403, array('error' => 'unknown_host'));

// Les seuls fichiers envoyés : jamais les réglages ni la clé privée
$pages = array('/' => array('index.html', 'text/html'), '/index.html' => array('index.html', 'text/html'), '/vas.js' => array('vas.js', 'text/javascript'), '/vas.css' => array('vas.css', 'text/css'));
if (isset($pages[$path])) {
	header('Content-Type: '.$pages[$path][1].'; charset=utf-8');
	header('Content-Security-Policy: default-src \'self\'; frame-ancestors \'none\'');
	readfile(__DIR__.'/'.$pages[$path][0]);
	exit;
}

try {
	if (($path == '/status') && ($_SERVER['REQUEST_METHOD'] == 'GET')) {
		$jobs = array();
		foreach (vas_jobs() as $type => $job) if (in_array($type, $settings['job_types'], true)) $jobs[$type] = $job['input'];
		$status = array('ai_url' => $settings['ai_url'], 'votation_url' => $settings['votation_url'], 'languages' => array_keys(LANGUAGES), 'jobs' => $jobs);
		// Chaque genre de modèle peut manquer sans gêner l'autre
		foreach (array('text_model', 'embedding_model') as $name) {
			try { $status[$name] = choose_model($settings, $name); }
			catch (JobError $error) { $status[$name] = ''; $status['error'] = $error->getMessage(); }
		}
		reply(200, $status);
	}
	if (($path == '/job') && ($_SERVER['REQUEST_METHOD'] == 'POST')) {
		// Ce type de contenu oblige le navigateur à demander la permission avant un envoi depuis un autre site, et ce serveur ne la donne pas
		if (!str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) reply(415, array('error' => 'json_only'));
		$job = json_decode(file_get_contents('php://input'), true);
		if (!is_array($job) || !is_string($job['job_type'] ?? null) || !is_array($job['input'] ?? null)) reply(400, array('error' => 'invalid_job'));
		$start = microtime(true);
		$done = do_job($job['job_type'], $job['input'], $settings);
		reply(200, $done + array('seconds' => round(microtime(true) - $start, 1)));
	}
	reply(404, array('error' => 'unknown_route'));
}
catch (JobError $error) { reply(preg_match('/_input_|^job_type/', $error->getMessage()) ? 400 : 502, array('error' => $error->getMessage())); }
