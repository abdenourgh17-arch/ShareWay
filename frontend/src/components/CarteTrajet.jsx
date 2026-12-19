// Carte du trajet : les deux villes et l'itinéraire routier entre elles.
// - Fond de carte et coordonnées des villes : voir geo.js
// - Itinéraire, distance et durée : OSRM (calcul d'itinéraire libre)
// Si un de ces services ne répond pas, la page du trajet reste utilisable sans carte.
import { useEffect, useRef, useState } from 'react';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { COULEURS, TUILES, geocoder } from '../geo.js';

async function itineraire(depart, arrivee) {
  // OSRM attend "longitude,latitude"
  const url = `https://router.project-osrm.org/route/v1/driving/${depart[1]},${depart[0]};${arrivee[1]},${arrivee[0]}?overview=full&geometries=geojson`;
  const reponse = await fetch(url);
  const donnees = await reponse.json();
  if (donnees.code !== 'Ok' || !donnees.routes?.length) throw new Error('Itinéraire introuvable');

  const route = donnees.routes[0];
  return {
    points: route.geometry.coordinates.map(([lon, lat]) => [lat, lon]),
    km: Math.round(route.distance / 1000),
    minutes: Math.round(route.duration / 60),
  };
}

function duree(minutes) {
  const h = Math.floor(minutes / 60);
  const m = minutes % 60;
  return h ? `${h} h ${String(m).padStart(2, '0')}` : `${m} min`;
}

export default function CarteTrajet({ depart, arrivee }) {
  const zone = useRef(null);
  const [etat, setEtat] = useState('chargement'); // 'chargement' | 'pret' | 'indisponible'
  const [infos, setInfos] = useState(null);

  useEffect(() => {
    let annule = false;
    let carte = null;

    async function dessiner() {
      try {
        const [a, b] = await Promise.all([geocoder(depart), geocoder(arrivee)]);
        let trace = null;
        try {
          trace = await itineraire(a, b);
        } catch {
          trace = null; // pas d'itinéraire routier : on reliera les villes par une ligne droite
        }
        if (annule || !zone.current) return;

        carte = L.map(zone.current, { scrollWheelZoom: false, attributionControl: true });
        L.tileLayer(TUILES.url, TUILES.options).addTo(carte);

        const points = trace ? trace.points : [a, b];
        // La route de nuit : un trait jaune "phares", bordé de bleu nuit pour le détacher du fond
        L.polyline(points, { color: COULEURS.nuit, weight: 10, opacity: 0.9, lineCap: 'round', lineJoin: 'round' }).addTo(carte);
        L.polyline(points, { color: COULEURS.phare, weight: 4, lineCap: 'round', lineJoin: 'round' }).addTo(carte);

        L.circleMarker(a, { radius: 9, color: COULEURS.nuit, weight: 3, fillColor: COULEURS.phare, fillOpacity: 1 })
          .bindTooltip(depart, { permanent: true, direction: 'top', offset: [0, -10], className: 'carte-etiquette' })
          .addTo(carte);
        L.circleMarker(b, { radius: 9, color: COULEURS.clair, weight: 5, fillColor: COULEURS.nuit, fillOpacity: 1 })
          .bindTooltip(arrivee, { permanent: true, direction: 'top', offset: [0, -10], className: 'carte-etiquette' })
          .addTo(carte);

        carte.fitBounds(L.latLngBounds(points), { padding: [40, 40] });
        setInfos(trace ? { km: trace.km, duree: duree(trace.minutes) } : null);
        setEtat('pret');
      } catch {
        if (!annule) setEtat('indisponible');
      }
    }

    setEtat('chargement');
    dessiner();

    // Nettoyage quand on quitte la page (ou que les villes changent)
    return () => {
      annule = true;
      if (carte) carte.remove();
    };
  }, [depart, arrivee]);

  if (etat === 'indisponible') {
    return <p className="carte-indisponible">La carte de ce trajet n'est pas disponible pour le moment.</p>;
  }

  return (
    <figure className="carte">
      <div ref={zone} className="carte-zone" data-chargement={etat === 'chargement' || undefined} role="img" aria-label={`Carte de l'itinéraire de ${depart} à ${arrivee}`} />
      <figcaption>
        {etat === 'chargement' && 'Calcul de l\'itinéraire…'}
        {etat === 'pret' && infos && <>Environ <strong>{infos.km} km</strong>, soit <strong>{infos.duree}</strong> de route, d'après OpenStreetMap.</>}
        {etat === 'pret' && !infos && 'Itinéraire routier indisponible : les deux villes sont reliées à vol d\'oiseau.'}
      </figcaption>
    </figure>
  );
}
