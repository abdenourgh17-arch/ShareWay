// Carte de l'accueil : chaque trajet trouvé est dessiné en arc entre ses deux villes.
// Survoler un trajet dans la liste allume son arc, et inversement.
import { useEffect, useRef, useState } from 'react';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { COULEURS, TUILES, geocoder } from '../geo.js';

const STYLE_NORMAL = { color: COULEURS.phare, weight: 2.5, opacity: 0.6 };
const STYLE_ETEINT = { color: COULEURS.phare, weight: 2, opacity: 0.2 };
const STYLE_ALLUME = { color: COULEURS.phare, weight: 5, opacity: 1 };

// Points d'une courbe entre a et b (courbe de Bézier).
// Le sommet est décalé sur le côté : l'aller et le retour ne se superposent donc pas.
function arc(a, b, courbure) {
  const sommet = [
    (a[0] + b[0]) / 2 + (b[1] - a[1]) * courbure,
    (a[1] + b[1]) / 2 - (b[0] - a[0]) * courbure,
  ];
  const points = [];
  for (let i = 0; i <= 32; i++) {
    const t = i / 32;
    const u = 1 - t;
    points.push([
      u * u * a[0] + 2 * u * t * sommet[0] + t * t * b[0],
      u * u * a[1] + 2 * u * t * sommet[1] + t * t * b[1],
    ]);
  }
  return points;
}

export default function CarteAccueil({ trajets, actif, onActif }) {
  const zone = useRef(null);
  const carte = useRef(null);
  const calque = useRef(null);       // contient les arcs et les villes
  const arcs = useRef(new Map());    // id du trajet -> son arc
  const [points, setPoints] = useState({}); // ville -> [lat, lon]

  // 1. Créer la carte, une seule fois
  useEffect(() => {
    const c = L.map(zone.current, { scrollWheelZoom: false }).setView([46.5, 2.5], 5);
    L.tileLayer(TUILES.url, TUILES.options).addTo(c);
    calque.current = L.layerGroup().addTo(c);
    carte.current = c;

    // Si la zone change de taille (rotation du téléphone), Leaflet doit se recalculer
    const observateur = new ResizeObserver(() => c.invalidateSize());
    observateur.observe(zone.current);
    return () => {
      observateur.disconnect();
      c.remove();
    };
  }, []);

  // 2. Trouver les coordonnées des villes (une ville introuvable n'est simplement pas dessinée)
  useEffect(() => {
    let annule = false;
    const villes = new Set(trajets.flatMap((t) => [t.ville_depart, t.ville_arrivee]));
    villes.forEach((ville) => {
      geocoder(ville)
        .then((point) => {
          if (!annule) setPoints((avant) => (avant[ville] ? avant : { ...avant, [ville]: point }));
        })
        .catch(() => {});
    });
    return () => { annule = true; };
  }, [trajets]);

  // 3. Dessiner les arcs et les villes
  useEffect(() => {
    calque.current.clearLayers();
    arcs.current.clear();
    const villes = new Map();
    const dejaVus = {}; // plusieurs trajets identiques : on écarte un peu plus chaque arc

    trajets.forEach((t) => {
      const a = points[t.ville_depart];
      const b = points[t.ville_arrivee];
      if (!a || !b) return;
      villes.set(t.ville_depart, a);
      villes.set(t.ville_arrivee, b);

      const cle = `${t.ville_depart}>${t.ville_arrivee}`;
      dejaVus[cle] = (dejaVus[cle] || 0) + 1;
      const trace = arc(a, b, 0.12 + dejaVus[cle] * 0.08);

      const ligne = L.polyline(trace, { ...STYLE_NORMAL, className: 'carte-arc', interactive: false }).addTo(calque.current);
      ligne.getElement()?.setAttribute('pathLength', '1'); // pour l'animation de tracé (styles.css)
      arcs.current.set(t.id, ligne);

      // Ligne invisible et plus large, facile à viser à la souris ou au doigt
      L.polyline(trace, { weight: 18, opacity: 0 })
        .on('mouseover', () => onActif(t.id))
        .on('mouseout', () => onActif(null))
        .on('click', () => { window.location.hash = `#/trajets/${t.id}`; })
        .addTo(calque.current);
    });

    villes.forEach((point, nom) => {
      L.circleMarker(point, { radius: 5, color: COULEURS.nuit, weight: 2, fillColor: COULEURS.clair, fillOpacity: 1 })
        .bindTooltip(nom, { direction: 'top', offset: [0, -6], className: 'carte-etiquette' })
        .addTo(calque.current);
    });

    if (villes.size) {
      carte.current.fitBounds(L.latLngBounds([...villes.values()]), { padding: [36, 36], maxZoom: 9, animate: false });
    }
  }, [trajets, points, onActif]);

  // 4. Allumer le trajet survolé, atténuer les autres
  useEffect(() => {
    const unArcAllume = arcs.current.has(actif);
    arcs.current.forEach((ligne, id) => {
      if (!unArcAllume) ligne.setStyle(STYLE_NORMAL);
      else ligne.setStyle(id === actif ? STYLE_ALLUME : STYLE_ETEINT);
    });
    if (unArcAllume) arcs.current.get(actif).bringToFront();
  }, [actif, trajets, points]);

  return (
    <div className="carte-accueil">
      <div ref={zone} className="carte-zone" role="region" aria-label="Carte des trajets trouvés. Les mêmes trajets sont dans la liste." />
    </div>
  );
}
