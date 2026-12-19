// Fonctions d'affichage (dates, prix) en français

// "2026-12-18 14:30:00" (format SQL) → objet Date
export const versDate = (sql) => new Date(String(sql).replace(' ', 'T'));

export const jourCourt = (sql) =>
  versDate(sql).toLocaleDateString('fr-FR', { weekday: 'short', day: 'numeric', month: 'short' });

export const jourLong = (sql) =>
  versDate(sql).toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });

export const heure = (sql) =>
  versDate(sql).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });

const euros = new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' });
export const prix = (valeur) => euros.format(valeur);

export const pluriel = (n, mot) => `${n} ${mot}${n > 1 ? 's' : ''}`;

export const estPasse = (sql) => versDate(sql).getTime() < Date.now();
