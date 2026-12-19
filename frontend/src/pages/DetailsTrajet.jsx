// Page d'un trajet : informations + réservation
import { useEffect, useState } from 'react';
import { AnimatePresence, motion } from 'framer-motion';
import { get, post } from '../api.js';
import { useApp } from '../contexte.jsx';
import { Lien } from '../router.jsx';
import Itineraire from '../components/Itineraire.jsx';
import CarteTrajet from '../components/CarteTrajet.jsx';
import { heure, jourLong, pluriel, prix } from '../format.js';

const STATUTS = { ouvert: 'Ouvert à la réservation', complet: 'Complet', annule: 'Annulé', termine: 'Terminé' };

export default function DetailsTrajet({ id }) {
  const { utilisateur, notifier } = useApp();
  const [trajet, setTrajet] = useState(null);
  const [erreur, setErreur] = useState('');
  const [nbPlaces, setNbPlaces] = useState(1);
  const [envoi, setEnvoi] = useState(false);

  async function charger() {
    try {
      const d = await get(`/trajets/${id}`);
      setTrajet(d.trajet);
    } catch (err) {
      setErreur(err.message);
    }
  }

  useEffect(() => {
    charger();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [id, utilisateur]);

  async function reserver(e) {
    e.preventDefault();
    setEnvoi(true);
    try {
      const d = await post(`/trajets/${id}/reservations`, { nb_places: Number(nbPlaces) });
      notifier(d.message);
      await charger();
    } catch (err) {
      notifier(err.message, 'erreur');
    } finally {
      setEnvoi(false);
    }
  }

  if (erreur) {
    return (
      <section className="page etroite">
        <h1>Trajet introuvable</h1>
        <p>{erreur}</p>
        <Lien vers="/" className="bouton">Revenir à la recherche</Lien>
      </section>
    );
  }
  if (!trajet) return <p className="chargement">Chargement du trajet…</p>;

  const estConducteur = utilisateur && utilisateur.id === trajet.conducteur_id;
  const reservable = trajet.statut === 'ouvert' && trajet.places_disponibles > 0;

  return (
    <section className="page details">
      <Lien vers="/" className="retour">Retour aux trajets</Lien>

      <div className="details-grille">
        <div>
          {/* L'heure en grand, la date dessous : on lit le trajet comme un billet */}
          <p className="details-quand">
            <span className="details-heure">{heure(trajet.date_depart)}</span>
            <span className="details-date">{jourLong(trajet.date_depart)}</span>
          </p>
          <Itineraire depart={trajet.ville_depart} arrivee={trajet.ville_arrivee} taille="grand" />

          <dl className="details-infos">
            <div><dt>Conducteur</dt><dd>{trajet.conducteur} {trajet.conducteur_nom?.[0]}.{trajet.note_conducteur ? `, noté ${trajet.note_conducteur.toLocaleString('fr-FR')} sur 5` : ''}</dd></div>
            <div><dt>Places</dt><dd>{trajet.places_disponibles} libre{trajet.places_disponibles > 1 ? 's' : ''} sur {trajet.places_total}</dd></div>
            <div><dt>Statut</dt><dd>{STATUTS[trajet.statut] || trajet.statut}</dd></div>
          </dl>

          <CarteTrajet depart={trajet.ville_depart} arrivee={trajet.ville_arrivee} />

          {trajet.description && (
            <div className="details-description">
              <h2>Le mot du conducteur</h2>
              <p>{trajet.description}</p>
            </div>
          )}
        </div>

        <aside className="reservation" aria-label="Réservation">
          <p className="reservation-prix">{prix(trajet.prix)}<span> par passager</span></p>

          {!utilisateur ? (
            <>
              <p>Connectez-vous pour réserver une place.</p>
              <Lien vers={`/connexion?retour=/trajets/${trajet.id}`} className="bouton bouton-large">Se connecter</Lien>
            </>
          ) : estConducteur ? (
            <p>C'est votre trajet. Les réservations apparaissent dans votre compte.</p>
          ) : trajet.ma_reservation ? (
            <motion.div
              className="reservation-confirmee"
              initial={{ opacity: 0, scale: 0.97 }}
              animate={{ opacity: 1, scale: 1 }}
              transition={{ duration: 0.22, ease: 'easeOut' }}
            >
              <p className="message message-succes">Vous avez réservé {pluriel(trajet.ma_reservation.nb_places, 'place')}.</p>
              <Lien vers="/compte">Gérer mes réservations</Lien>
            </motion.div>
          ) : reservable ? (
            <form onSubmit={reserver}>
              <label htmlFor="nb-places">Nombre de places</label>
              <select id="nb-places" value={nbPlaces} onChange={(e) => setNbPlaces(e.target.value)}>
                {Array.from({ length: trajet.places_disponibles }, (_, i) => i + 1).map((n) => (
                  <option key={n} value={n}>{n}</option>
                ))}
              </select>
              <p className="reservation-total">
                Total :{' '}
                <AnimatePresence mode="popLayout" initial={false}>
                  <motion.strong
                    key={nbPlaces}
                    initial={{ opacity: 0, y: -6 }}
                    animate={{ opacity: 1, y: 0 }}
                    exit={{ opacity: 0, y: 6 }}
                    transition={{ duration: 0.16 }}
                    style={{ display: 'inline-block' }}
                  >
                    {prix(trajet.prix * nbPlaces)}
                  </motion.strong>
                </AnimatePresence>
              </p>
              <button type="submit" className="bouton bouton-large" disabled={envoi}>
                {envoi ? 'Réservation…' : `Réserver ${pluriel(Number(nbPlaces), 'place')}`}
              </button>
            </form>
          ) : (
            <p>Ce trajet n'est plus disponible à la réservation.</p>
          )}
        </aside>
      </div>
    </section>
  );
}
