// Mon compte : mes réservations (avec annulation) et mes trajets proposés
import { useEffect, useState } from 'react';
import { motion } from 'framer-motion';
import { get, post } from '../api.js';
import { useApp } from '../contexte.jsx';
import { Lien } from '../router.jsx';
import Itineraire from '../components/Itineraire.jsx';
import { estPasse, heure, jourCourt, pluriel, prix } from '../format.js';

const STATUTS = {
  confirmee: 'Confirmée', en_attente: 'En attente', refusee: 'Refusée', annulee: 'Annulée',
  ouvert: 'Ouvert', complet: 'Complet', annule: 'Annulé', termine: 'Terminé',
};

export default function Compte() {
  const { utilisateur, notifier } = useApp();
  const [onglet, setOnglet] = useState('reservations');
  const [reservations, setReservations] = useState(null);
  const [trajets, setTrajets] = useState(null);

  async function charger() {
    const [r, t] = await Promise.all([get('/moi/reservations'), get('/moi/trajets')]);
    setReservations(r.reservations);
    setTrajets(t.trajets);
  }

  useEffect(() => {
    if (utilisateur) charger().catch((err) => notifier(err.message, 'erreur'));
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [utilisateur]);

  async function annuler(resa) {
    if (!window.confirm(`Annuler votre réservation ${resa.ville_depart} – ${resa.ville_arrivee} ?`)) return;
    try {
      const d = await post(`/reservations/${resa.id}/annuler`);
      notifier(d.message);
      await charger();
    } catch (err) {
      notifier(err.message, 'erreur');
    }
  }

  if (!utilisateur) {
    return (
      <section className="page etroite">
        <h1>Mon compte</h1>
        <p>Connectez-vous pour voir vos trajets et vos réservations.</p>
        <Lien vers="/connexion?retour=/compte" className="bouton">Se connecter</Lien>
      </section>
    );
  }

  return (
    <section className="page">
      <h1>Bonjour {utilisateur.prenom}</h1>

      <div className="onglets onglets-page" role="tablist" aria-label="Mon compte">
        <button type="button" role="tab" aria-selected={onglet === 'reservations'} onClick={() => setOnglet('reservations')}>
          Mes réservations{reservations ? ` (${reservations.length})` : ''}
        </button>
        <button type="button" role="tab" aria-selected={onglet === 'trajets'} onClick={() => setOnglet('trajets')}>
          Mes trajets proposés{trajets ? ` (${trajets.length})` : ''}
        </button>
      </div>

      {onglet === 'reservations' && reservations && (
        reservations.length === 0 ? (
          <div className="vide">
            <p>Vous n'avez aucune réservation.</p>
            <Lien vers="/" className="bouton">Trouver un trajet</Lien>
          </div>
        ) : (
          <ul className="liste-compte">
            {reservations.map((r) => (
              <motion.li
                key={r.id}
                layout="position"
                className={r.statut === 'annulee' ? 'est-annule' : undefined}
                initial={{ opacity: 0, y: 8 }}
                animate={{ opacity: r.statut === 'annulee' ? 0.6 : 1, y: 0 }}
                transition={{ duration: 0.2 }}
              >
                <div className="ligne-quand">
                  <span className="ligne-heure">{heure(r.date_depart)}</span>
                  <span className="ligne-jour">{jourCourt(r.date_depart)}</span>
                </div>
                <Lien vers={`/trajets/${r.trajet_id}`}><Itineraire depart={r.ville_depart} arrivee={r.ville_arrivee} /></Lien>
                <div className="ligne-infos">
                  <span className={`statut statut-${r.statut}`}>{STATUTS[r.statut] || r.statut}</span>
                  <span>{pluriel(r.nb_places, 'place')}, {prix(r.prix_total)}</span>
                </div>
                <div className="ligne-action">
                  {r.statut === 'confirmee' && !estPasse(r.date_depart) && (
                    <button type="button" className="bouton bouton-discret" onClick={() => annuler(r)}>Annuler</button>
                  )}
                </div>
              </motion.li>
            ))}
          </ul>
        )
      )}

      {onglet === 'trajets' && trajets && (
        trajets.length === 0 ? (
          <div className="vide">
            <p>Vous n'avez proposé aucun trajet.</p>
            <Lien vers="/proposer" className="bouton">Proposer un trajet</Lien>
          </div>
        ) : (
          <ul className="liste-compte">
            {trajets.map((t) => (
              <motion.li key={t.id} initial={{ opacity: 0, y: 8 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.2 }}>
                <div className="ligne-quand">
                  <span className="ligne-heure">{heure(t.date_depart)}</span>
                  <span className="ligne-jour">{jourCourt(t.date_depart)}</span>
                </div>
                <Lien vers={`/trajets/${t.id}`}><Itineraire depart={t.ville_depart} arrivee={t.ville_arrivee} /></Lien>
                <div className="ligne-infos">
                  <span className={`statut statut-${t.statut}`}>{STATUTS[t.statut] || t.statut}</span>
                  <span>{t.places_total - t.places_disponibles} réservée{t.places_total - t.places_disponibles > 1 ? 's' : ''} sur {t.places_total}</span>
                </div>
                <div className="ligne-prix">{prix(t.prix)}</div>
              </motion.li>
            ))}
          </ul>
        )
      )}
    </section>
  );
}
