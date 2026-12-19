// Publier un trajet, avec deux aides IA : suggestion de prix et rédaction de la description
import { useState } from 'react';
import { post } from '../api.js';
import { useApp } from '../contexte.jsx';
import { Lien, naviguer } from '../router.jsx';
import Champ from '../components/Champ.jsx';
import { prix as formatPrix } from '../format.js';

// Valeur minimale pour <input type="datetime-local"> : maintenant, à l'heure locale
function maintenantLocal() {
  const d = new Date();
  d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
  return d.toISOString().slice(0, 16);
}

export default function Proposer() {
  const { utilisateur, notifier } = useApp();
  const [f, setF] = useState({ ville_depart: '', ville_arrivee: '', date_depart: '', places: 3, prix: '', description: '' });
  const [suggestion, setSuggestion] = useState(null);
  const [ancienneDescription, setAncienneDescription] = useState(null);
  const [iaEnCours, setIaEnCours] = useState(''); // 'prix' | 'description' | ''
  const [erreur, setErreur] = useState('');
  const [envoi, setEnvoi] = useState(false);

  if (!utilisateur) {
    return (
      <section className="page etroite">
        <h1>Proposer un trajet</h1>
        <p>Connectez-vous pour publier un trajet et partager vos frais de route.</p>
        <Lien vers="/connexion?retour=/proposer" className="bouton">Se connecter</Lien>
      </section>
    );
  }

  const changer = (e) => setF({ ...f, [e.target.name]: e.target.value });
  const villesRemplies = f.ville_depart.trim() && f.ville_arrivee.trim();

  async function suggererPrix() {
    setIaEnCours('prix');
    setErreur('');
    try {
      const d = await post('/ia/prix', { ville_depart: f.ville_depart, ville_arrivee: f.ville_arrivee });
      setSuggestion(d.suggestion);
    } catch (err) {
      setErreur(err.message);
    } finally {
      setIaEnCours('');
    }
  }

  async function rediger() {
    setIaEnCours('description');
    setErreur('');
    try {
      // Ce qui est déjà écrit sert de notes pour l'IA
      const d = await post('/ia/description', { ...f, notes: f.description });
      setAncienneDescription(f.description);
      setF({ ...f, description: d.description });
    } catch (err) {
      setErreur(err.message);
    } finally {
      setIaEnCours('');
    }
  }

  function annulerRedaction() {
    setF({ ...f, description: ancienneDescription });
    setAncienneDescription(null);
  }

  async function publier(e) {
    e.preventDefault();
    setEnvoi(true);
    setErreur('');
    try {
      const d = await post('/trajets', { ...f, places: Number(f.places), prix: Number(f.prix) });
      notifier('Votre trajet est publié.');
      naviguer(`/trajets/${d.id}`);
    } catch (err) {
      setErreur(err.message);
      setEnvoi(false);
    }
  }

  return (
    <section className="page etroite">
      <h1>Proposer un trajet</h1>
      <p className="intro">Indiquez votre itinéraire. L'assistant peut vous suggérer un prix juste et rédiger l'annonce.</p>

      <form className="formulaire" onSubmit={publier}>
        <fieldset className="groupe-villes">
          <legend className="sr-only">Itinéraire</legend>
          <Champ label="Départ" name="ville_depart" value={f.ville_depart} onChange={changer} required placeholder="Ex. : Bastia" autoComplete="off" />
          <Champ label="Arrivée" name="ville_arrivee" value={f.ville_arrivee} onChange={changer} required placeholder="Ex. : Corte" autoComplete="off" />
        </fieldset>

        <div className="rangee">
          <Champ label="Date et heure de départ" type="datetime-local" name="date_depart" value={f.date_depart} onChange={changer} min={maintenantLocal()} required />
          <Champ label="Places proposées" type="number" name="places" min="1" max="8" value={f.places} onChange={changer} required />
        </div>

        <div className="bloc-ia">
          <div className="rangee rangee-bas">
            <Champ label="Prix par passager (€)" type="number" name="prix" min="0" max="500" step="0.5" value={f.prix} onChange={changer} required />
            <button type="button" className="bouton bouton-secondaire" onClick={suggererPrix} disabled={!villesRemplies || iaEnCours !== ''}>
              {iaEnCours === 'prix' ? 'Calcul…' : 'Suggérer un prix'}
            </button>
          </div>
          {suggestion && (
            <div className="suggestion" aria-live="polite">
              <p>
                <strong>{formatPrix(suggestion.prix_conseille)} conseillés</strong>
                {suggestion.distance_km > 0 && <> pour environ {suggestion.distance_km} km</>}
                {' '}(fourchette {formatPrix(suggestion.prix_min)} à {formatPrix(suggestion.prix_max)}).
              </p>
              <p className="aide">{suggestion.explication}</p>
              <button type="button" className="lien-bouton" onClick={() => setF({ ...f, prix: String(suggestion.prix_conseille) })}>
                Utiliser {formatPrix(suggestion.prix_conseille)}
              </button>
            </div>
          )}
        </div>

        <div className="bloc-ia">
          <Champ
            label="Description"
            aide="Écrivez quelques notes (bagages, pauses, lieu de départ) puis laissez l'assistant rédiger l'annonce. Relisez toujours le texte proposé."
            enfant={(id) => (
              <textarea id={id} name="description" rows={5} maxLength={1000} value={f.description} onChange={changer} placeholder="Ex. : départ gare, petits bagages, une pause à mi-chemin" />
            )}
          />
          <div className="actions-ia">
            <button type="button" className="bouton bouton-secondaire" onClick={rediger} disabled={!villesRemplies || iaEnCours !== ''}>
              {iaEnCours === 'description' ? 'Rédaction…' : "Rédiger avec l'assistant"}
            </button>
            {ancienneDescription !== null && (
              <button type="button" className="lien-bouton" onClick={annulerRedaction}>Revenir à mon texte</button>
            )}
          </div>
          {!villesRemplies && <p className="aide">Renseignez le départ et l'arrivée pour activer l'assistant.</p>}
        </div>

        {erreur && <p className="message message-erreur" role="alert">{erreur}</p>}

        <button type="submit" className="bouton bouton-grand" disabled={envoi}>
          {envoi ? 'Publication…' : 'Publier le trajet'}
        </button>
      </form>
    </section>
  );
}
