// Outils communs aux deux cartes (accueil et page d'un trajet)
// - Fond de carte : OpenStreetMap (gratuit, sans clé), assombri en CSS (.leaflet-tile-pane dans styles.css)
// - Coordonnées des villes : Nominatim (géocodage d'OpenStreetMap)

export const TUILES = {
  url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
  options: {
    maxZoom: 18,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">contributeurs OpenStreetMap</a>',
  },
};

// Mêmes couleurs que les variables en haut de styles.css
export const COULEURS = { nuit: '#0d1726', phare: '#f5b800', clair: '#eaf0f7' };

// Villes courantes : coordonnées connues d'avance, donc affichées sans attendre Internet
const VILLES = {
  ajaccio: [41.9192, 8.7386],
  bastia: [42.6973, 9.4509],
  bordeaux: [44.8378, -0.5792],
  bruxelles: [50.8503, 4.3517],
  corte: [42.3062, 9.1509],
  grenoble: [45.1885, 5.7245],
  lille: [50.6292, 3.0573],
  lyon: [45.764, 4.8357],
  marseille: [43.2965, 5.3698],
  montpellier: [43.6108, 3.8767],
  nantes: [47.2184, -1.5536],
  nice: [43.7102, 7.262],
  paris: [48.8566, 2.3522],
  rennes: [48.1173, -1.6778],
  strasbourg: [48.5734, 7.7521],
  toulouse: [43.6047, 1.4442],
};

// Petit cache dans le navigateur : on ne redemande pas une ville déjà trouvée
function lireCache(cle) {
  try {
    return JSON.parse(localStorage.getItem(cle));
  } catch {
    return null;
  }
}
function ecrireCache(cle, valeur) {
  try {
    localStorage.setItem(cle, JSON.stringify(valeur));
  } catch {
    // stockage indisponible : tant pis, on redemandera
  }
}

const enCours = new Map();      // une seule demande par ville, même si deux cartes la veulent
let file = Promise.resolve();   // file d'attente : Nominatim accepte 1 requête par seconde

async function demander(ville, cle) {
  const url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&accept-language=fr&q=' + encodeURIComponent(ville);
  const reponse = await fetch(url, { headers: { Accept: 'application/json' } });
  if (!reponse.ok) throw new Error('Service de géocodage indisponible');
  const resultats = await reponse.json();
  if (!resultats.length) throw new Error(`Ville introuvable : ${ville}`);

  const point = [Number(resultats[0].lat), Number(resultats[0].lon)];
  ecrireCache(cle, point);
  return point;
}

// Renvoie (une promesse de) [latitude, longitude]
export function geocoder(ville) {
  const nom = ville.trim().toLowerCase();
  if (VILLES[nom]) return Promise.resolve(VILLES[nom]);

  const cle = 'sw-ville:' + nom;
  const enCache = lireCache(cle);
  if (enCache) return Promise.resolve(enCache);

  if (!enCours.has(nom)) {
    const resultat = file.then(() => demander(ville, cle));
    enCours.set(nom, resultat);
    // La demande suivante attend la fin de celle-ci, plus une seconde
    file = resultat.catch(() => {}).then(() => new Promise((suite) => setTimeout(suite, 1000)));
  }
  return enCours.get(nom);
}
