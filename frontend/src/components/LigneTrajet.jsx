import { motion } from 'framer-motion';
import { Lien } from '../router.jsx';
import Itineraire from './Itineraire.jsx';
import { heure, jourCourt, pluriel, prix } from '../format.js';

// Une ligne de la liste des résultats, lue comme un horaire : heure | trajet | prix
// rang : position dans la liste, pour faire arriver les lignes l'une après l'autre
// allume / onActif : lien avec la carte de l'accueil (survol ou focus clavier)
export default function LigneTrajet({ trajet, rang = 0, allume = false, onActif = () => {}, ref }) {
  return (
    <motion.li
      ref={ref}
      onMouseEnter={() => onActif(trajet.id)}
      onMouseLeave={() => onActif(null)}
      onFocus={() => onActif(trajet.id)}
      onBlur={() => onActif(null)}
      layout="position"
      initial={{ opacity: 0, y: 10 }}
      animate={{ opacity: 1, y: 0 }}
      exit={{ opacity: 0, transition: { duration: 0.15 } }}
      transition={{ duration: 0.22, ease: 'easeOut', delay: Math.min(rang, 8) * 0.035 }}
    >
      <Lien vers={`/trajets/${trajet.id}`} className={`ligne-trajet${allume ? ' est-allume' : ''}`}>
        <div className="ligne-quand">
          <span className="ligne-heure">{heure(trajet.date_depart)}</span>
          <span className="ligne-jour">{jourCourt(trajet.date_depart)}</span>
        </div>
        <Itineraire depart={trajet.ville_depart} arrivee={trajet.ville_arrivee} />
        <div className="ligne-infos">
          <span>{trajet.conducteur}{trajet.note_conducteur ? ` ★ ${trajet.note_conducteur.toLocaleString('fr-FR')}` : ''}</span>
          <span>{pluriel(trajet.places_disponibles, 'place')} libre{trajet.places_disponibles > 1 ? 's' : ''}</span>
        </div>
        <div className="ligne-prix">{prix(trajet.prix)}</div>
      </Lien>
    </motion.li>
  );
}
