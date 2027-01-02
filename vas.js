//========================================================================
// LA PAGE D'ESSAI DU VOLONTAIRE
//========================================================================
// Elle ne parle qu'à vas_json.php, sur le même ordinateur. Le formulaire de chaque travail vient de la liste de vas_jobs.php.

const byId = id => document.getElementById(id);

// Le nom de chaque travail, son explication, et des textes de départ que l'on peut changer
const JOBS = {
	comparing: { title: 'Comparer deux textes', help: 'SAME : même sens. DIFFERENT : sens différent. SUBTLE : le sens change dans un détail. UNRELATED : aucun rapport.',
		sample: { first: 'Il faut manger, les enfants', second: 'Il faut manger les enfants' } },
	translating: { title: 'Traduire', help: 'Les mots entre accolades doivent rester tels quels.',
		sample: { text: 'J\'aimerais de la {meal} pour le déjeuner chaque {day}', source: 'fr', languages: 'en, de, es' } },
	asking: { title: 'Poser des questions de compréhension', help: 'Six réponses au choix par question, dont une seule est bonne.',
		sample: { text: 'Le projet propose d\'ouvrir la bibliothèque le dimanche de 10 h à 17 h. Deux personnes seraient embauchées, pour 48 000 euros par an, payés par la commune. L\'essai durerait un an, puis les habitants voteraient pour continuer ou arrêter.', count: 2, language: 'fr' } },
	summarizing: { title: 'Résumer', help: 'Le résumé garde les avantages et les inconvénients.',
		sample: { text: 'Le projet propose d\'ouvrir la bibliothèque le dimanche de 10 h à 17 h. Les familles et les étudiants pourraient enfin en profiter. Deux personnes seraient embauchées, pour 48 000 euros par an, payés par la commune, ce qui retarderait la réparation du toit de l\'école. L\'essai durerait un an.', words: 30, language: 'fr' } },
	writing: { title: 'Rédiger un chapitre', help: 'À partir de quelques notes.',
		sample: { notes: 'Le référendum : une question posée directement aux citoyens. Réponse par oui ou par non. Il faut une question claire.', words: 120, language: 'fr' } },
	sorting: { title: 'Classer une opinion', help: 'Réponse : le numéro de l\'argument le plus proche, ou FOR (pour) ou AGAINST (contre) s\'il n\'y en a pas.',
		sample: { project: 'Servir un gâteau au chocolat chaque vendredi à la cantine', opinion: 'Ça fait grossir', arguments: [{ uuid: '1', parent: 'FOR', comment: 'Les enfants apprennent à goûter' }, { uuid: '2', parent: 'AGAINST', comment: 'Trop de sucre pour la santé' }] } },
	questioning: { title: 'Questionner une idée', help: 'Des questions bienveillantes, pour aider l\'auteur à améliorer son projet.',
		sample: { project: 'Rendre les bus gratuits dans toute la ville', count: 3, language: 'fr' } },
	embedding: { title: 'Changer un texte en nombres', help: 'Ces nombres servent à trouver les textes qui se ressemblent. Il faut un modèle d\'« embedding ».',
		sample: { text: 'Rendre les bus gratuits dans toute la ville' } }
};

// Le nom de chaque champ
const FIELDS = { text: 'Texte', first: 'Premier texte', second: 'Second texte', notes: 'Notes', project: 'Projet', opinion: 'Opinion à classer', arguments: 'Arguments déjà classés (JSON)',
	count: 'Nombre de questions', words: 'Nombre de mots', language: 'Langue de la réponse', source: 'Langue du texte', languages: 'Traduire en (codes séparés par des virgules)' };

// Les erreurs les plus courantes. Les autres s'affichent avec leur code
const ERRORS = {
	ai_not_reachable: 'Le logiciel d\'intelligence artificielle ne répond pas. Démarrez son serveur local, et vérifiez ai_url dans settings.php.',
	no_text_model: 'Aucun modèle qui écrit n\'a été trouvé. Chargez-en un dans votre logiciel.',
	no_embedding_model: 'Aucun modèle d\'« embedding » n\'a été trouvé : ce travail est le seul à en avoir besoin.',
	answer_cut_max_tokens: 'La réponse est trop longue. Augmentez max_tokens dans settings.php.',
	invalid_ai_answer: 'Le modèle n\'a pas répondu dans la forme demandée. Il est peut-être trop petit pour ce travail.',
	braces_changed: 'Le modèle a changé un mot entre accolades : la traduction est refusée.'
};
const explain = code => ERRORS[code] || 'Erreur : ' + code;

let jobs = {}; // les travaux acceptés et leurs champs, donnés par le serveur
let languages = [];

// Un appel au serveur de cette page. Une erreur devient une phrase
async function call(route, content = false) {
	const options = content ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(content) } : {};
	let answer;
	try { answer = await (await fetch(route, options)).json(); }
	catch { throw new Error('Le serveur de cette page ne répond pas. Est-il toujours démarré ?'); }
	if (!answer['jobs'] && answer['error']) throw new Error(explain(answer['error']));
	return answer;
}

async function showStatus() {
	byId('status_message').textContent = 'Vérification…';
	try {
		const status = await call('status');
		const lines = {
			'Logiciel d\'IA': status['ai_url'],
			'Modèle qui écrit': status['text_model'] || 'aucun',
			'Modèle d\'embedding': status['embedding_model'] || 'aucun',
			'Votation': status['votation_url'] || 'pas encore relié'
		};
		byId('status').replaceChildren(...Object.entries(lines).flatMap(([name, value]) => [newNode('dt', name), newNode('dd', value)]));
		byId('status_message').textContent = status['error'] ? explain(status['error']) : 'Votre ordinateur est prêt.';
		const first = !Object.keys(jobs).length;
		jobs = status['jobs'];
		languages = status['languages'];
		if (first) {
			byId('job_type').replaceChildren(...Object.keys(JOBS).filter(type => jobs[type]).map(type => new Option(JOBS[type].title, type)));
			showForm();
		}
	}
	catch (error) { byId('status_message').textContent = error.message; }
}

function newNode(tag, text) {
	const node = document.createElement(tag);
	node.textContent = text; // jamais innerHTML : un texte ne peut pas devenir du code
	return node;
}

// Le formulaire du travail choisi
function showForm() {
	const type = byId('job_type').value;
	if (!type) return;
	const inputs = Object.entries(jobs[type]).map(([name, kind]) => {
		const label = newNode('label', FIELDS[name] || name);
		label.append(newInput(name, kind, JOBS[type].sample[name]));
		return label;
	});
	byId('job_help').textContent = JOBS[type].help;
	byId('job_form').replaceChildren(...inputs, newNode('button', 'Essayer'));
	byId('job_message').textContent = '';
	byId('job_answer').hidden = true;
}

function newInput(name, kind, sample) {
	const input = document.createElement((kind == 'langue') ? 'select' : ((kind == 'texte') || (kind == 'arguments')) ? 'textarea' : 'input');
	input.name = name;
	input.required = true;
	if (kind == 'langue') input.append(...languages.map(code => new Option(code)));
	if (kind == 'nombre') Object.assign(input, { type: 'number', min: 1, max: 1000 });
	input.value = (kind == 'arguments') ? JSON.stringify(sample, null, 1) : sample;
	if (input.tagName == 'TEXTAREA') input.rows = Math.min(8, Math.ceil(input.value.length / 70) + 1);
	return input;
}

// Chaque champ redevient un nombre, une liste ou un texte
function readInput(name, kind) {
	const value = byId('job_form').elements[name].value;
	if (kind == 'nombre') return Number(value);
	if (kind == 'langues') return value.split(',').map(code => code.trim()).filter(code => code);
	if (kind == 'arguments') return JSON.parse(value);
	return value;
}

async function tryJob(event) {
	event.preventDefault();
	const type = byId('job_type').value;
	const button = byId('job_form').querySelector('button');
	button.disabled = true;
	byId('job_type').disabled = true; // la réponse doit arriver sous le bon travail
	byId('job_answer').hidden = true;
	byId('job_message').textContent = 'Le modèle travaille…';
	try {
		const input = Object.fromEntries(Object.entries(jobs[type]).map(([name, kind]) => [name, readInput(name, kind)]));
		const done = await call('job', { job_type: type, input: input });
		byId('job_answer').textContent = (type == 'embedding')
			? done['output']['vector'].length + ' nombres : ' + done['output']['vector'].slice(0, 8).join(', ') + '…'
			: JSON.stringify(done['output'], null, 2);
		byId('job_answer').hidden = false;
		byId('job_message').textContent = 'Réponse en ' + done['seconds'].toLocaleString('fr') + ' s, avec ' + done['model'] + '.';
	}
	catch (error) { byId('job_message').textContent = (error instanceof SyntaxError) ? 'Les arguments ne sont pas du JSON valide.' : error.message; }
	button.disabled = false;
	byId('job_type').disabled = false;
}

byId('status_button').addEventListener('click', showStatus);
byId('job_type').addEventListener('change', showForm);
byId('job_form').addEventListener('submit', tryJob);
showStatus();
