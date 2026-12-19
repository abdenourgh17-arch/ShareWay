// Toutes les requêtes vers l'API PHP passent par cette fonction.
// En développement : /api (proxy Vite) ; après le build : ../../api/index.php
const BASE = import.meta.env.VITE_API_URL || '/api';

export async function api(chemin, { methode = 'GET', corps } = {}) {
  const options = { method: methode, credentials: 'same-origin', headers: {} };

  if (corps !== undefined) {
    // L'API refuse les POST qui ne sont pas en JSON (protection CSRF)
    options.headers['Content-Type'] = 'application/json';
    options.body = JSON.stringify(corps);
  }

  let reponse;
  try {
    reponse = await fetch(BASE + chemin, options);
  } catch {
    throw new Error('Serveur injoignable. Vérifiez que Apache est démarré dans XAMPP.');
  }

  let donnees = {};
  try {
    donnees = await reponse.json();
  } catch {
    // réponse vide ou non JSON
  }

  if (!reponse.ok) {
    throw new Error(donnees.erreur || `Erreur ${reponse.status}`);
  }
  return donnees;
}

// Raccourcis
export const get = (chemin) => api(chemin);
export const post = (chemin, corps = {}) => api(chemin, { methode: 'POST', corps });
