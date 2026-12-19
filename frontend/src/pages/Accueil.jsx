// Page d'accueil : recherche instantanée (filtres) ou recherche en une phrase (IA), puis résultats
import { useEffect, useRef, useState } from 'react';
import { AnimatePresence, motion } from 'framer-motion';
import { get, post } from '../api.js';
import CarteAccueil from '../components/CarteAccueil.jsx';
import LigneTrajet from '../components/LigneTrajet.jsx';
import { jourLong, pluriel, prix } from '../format.js';

const VIDE = { depart: '', arrivee: '', date: '', places_min: '', prix_max: '' };
const AUCUN = []; // liste vide partagée, tant que les trajets ne sont pas chargés
const DELAI_RECHERCHE = 350; // ms d'attente après la dernière frappe avant de chercher

// Arrivée orchestrée du bandeau : les éléments apparaissent l'un après l'autre
const bandeau = { cache: {}, visible: { transition: { staggerChildren: 0.08 } } };
const elementBandeau = {
  cache: { opacity: 0, y: 14 },
  visible: { opacity: 1, y: 0, transition: { duration: 0.24, ease: 'easeOut' } },
};

export default function Accueil({ params }) {
  const [mode, setMode] = useState('classique'); // 'classique' ou 'ia'
  const [filtres, setFiltres] = useState({ ...VIDE, depart: params.get('depart') || '', arrivee: params.get('arrivee') || '' });
  const [demande, setDemande] = useState('');
  const [trajets, setTrajets] = useState(null); // null = pas encore chargé
  const [villes, setVilles] = useState([]);     // suggestions pour les champs de villes
  const [compris, setCompris] = useState(null); // ce que l'IA a compris
  const [chargement, setChargement] = useState(false);
  const [erreur, setErreur] = useState('');
  const [actif, setActif] = useState(null);     // id du trajet survolé, allumé sur la carte et dans la liste
  const [rotation, setRotation] = useState(0);  // pour animer le bouton ⇅

  const numeroRequete = useRef(0);       // pour ignorer les réponses arrivées trop tard
  const ignorerProchaine = useRef(false); // quand l'IA remplit les filtres, on ne relance pas la recherche

  // Suggestions de villes : toutes les villes des trajets à venir, une seule fois
  useEffect(() => {
    get('/trajets')
      .then((d) => {
        const noms = new Set();
        d.trajets.forEach((t) => { noms.add(t.ville_depart); noms.add(t.ville_arrivee); });
        setVilles([...noms].sort((a, b) => a.localeCompare(b, 'fr')));
      })
      .catch(() => {});
  }, []);

  // Recherche instantanée : relancée à chaque changement de filtre, après un court délai
  useEffect(() => {
    if (ignorerProchaine.current) {
      ignorerProchaine.current = false;
      return;
    }
    const minuteur = setTimeout(() => chercher(filtres), trajets === null ? 0 : DELAI_RECHERCHE);
    return () => clearTimeout(minuteur);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [filtres]);

  async function chercher(f) {
    const numero = ++numeroRequete.current;
    setChargement(true);
    setErreur('');
    const requete = new URLSearchParams(Object.entries(f).filter(([, v]) => v !== '' && v !== 0));
    try {
      const d = await get('/trajets?' + requete.toString());
      if (numero === numeroRequete.current) setTrajets(d.trajets); // seulement la réponse la plus récente
    } catch (err) {
      if (numero === numeroRequete.current) setErreur(err.message);
    } finally {
      if (numero === numeroRequete.current) setChargement(false);
    }
  }

  function changer(e) {
    setCompris(null);
    setFiltres({ ...filtres, [e.target.name]: e.target.value });
  }

  function inverser() {
    setRotation(rotation + 180);
    setFiltres({ ...filtres, depart: filtres.arrivee, arrivee: filtres.depart });
  }

  function rechercheClassique(e) {
    e.preventDefault();
    setCompris(null);
    chercher(filtres); // recherche immédiate (Entrée ou clic), sans attendre le délai
  }

  async function rechercheIa(e) {
    e.preventDefault();
    if (!demande.trim()) return;
    const numero = ++numeroRequete.current;
    setChargement(true);
    setErreur('');
    try {
      const d = await post('/ia/recherche', { texte: demande });
      if (numero !== numeroRequete.current) return;
      setCompris(d.filtres);
      setTrajets(d.trajets);
      // On recopie les filtres trouvés dans le formulaire classique, pour pouvoir les ajuster
      ignorerProchaine.current = true;
      setFiltres({
        depart: d.filtres.depart,
        arrivee: d.filtres.arrivee,
        date: d.filtres.date,
        places_min: d.filtres.places_min || '',
        prix_max: d.filtres.prix_max || '',
      });
    } catch (err) {
      if (numero === numeroRequete.current) setErreur(err.message);
    } finally {
      if (numero === numeroRequete.current) setChargement(false);
    }
  }

  function toutAfficher() {
    setCompris(null);
    setDemande('');
    setFiltres(VIDE);
  }

  const filtresActifs = Object.values(filtres).some((v) => v !== '' && v !== 0);

  return (
    <>
      <motion.section className="hero" variants={bandeau} initial="cache" animate="visible">
        <motion.h1 variants={elementBandeau}>Où allez-vous&nbsp;?</motion.h1>
        <motion.p className="hero-texte" variants={elementBandeau}>
          Partagez la route et les frais avec des conducteurs qui font déjà le trajet.
        </motion.p>

        <motion.div className="recherche" variants={elementBandeau}>
          <div className="onglets" role="tablist" aria-label="Type de recherche">
            <button type="button" role="tab" aria-selected={mode === 'classique'} onClick={() => setMode('classique')}>
              Avec des filtres
            </button>
            <button type="button" role="tab" aria-selected={mode === 'ia'} onClick={() => setMode('ia')}>
              En une phrase
            </button>
          </div>

          <AnimatePresence mode="wait" initial={false}>
            {mode === 'classique' ? (
              <motion.form
                key="classique"
                className="recherche-classique"
                onSubmit={rechercheClassique}
                initial={{ opacity: 0 }}
                animate={{ opacity: 1 }}
                exit={{ opacity: 0 }}
                transition={{ duration: 0.15 }}
              >
                <div className="recherche-villes">
                  <span className="recherche-trace" aria-hidden="true"><i /><b /><i /></span>
                  <div className="recherche-ville">
                    <label htmlFor="r-depart">Départ</label>
                    <input id="r-depart" name="depart" value={filtres.depart} onChange={changer} placeholder="Ville de départ" autoComplete="off" list="villes-connues" />
                  </div>
                  <div className="recherche-ville">
                    <label htmlFor="r-arrivee">Arrivée</label>
                    <input id="r-arrivee" name="arrivee" value={filtres.arrivee} onChange={changer} placeholder="Ville d'arrivée" autoComplete="off" list="villes-connues" />
                  </div>
                  <motion.button
                    type="button"
                    className="inverser"
                    onClick={inverser}
                    aria-label="Inverser départ et arrivée"
                    title="Inverser"
                    animate={{ rotate: rotation }}
                    transition={{ duration: 0.25, ease: 'easeInOut' }}
                  >
                    ⇅
                  </motion.button>
                  <datalist id="villes-connues">
                    {villes.map((v) => <option key={v} value={v} />)}
                  </datalist>
                </div>
                <div className="recherche-options">
                  <label>
                    Date
                    <input type="date" name="date" value={filtres.date} onChange={changer} />
                  </label>
                  <label>
                    Places
                    <input type="number" name="places_min" min="1" max="8" value={filtres.places_min} onChange={changer} placeholder="Toutes" />
                  </label>
                  <label>
                    Prix max (€)
                    <input type="number" name="prix_max" min="0" step="1" value={filtres.prix_max} onChange={changer} placeholder="Tous" />
                  </label>
                  <button type="submit" className="bouton bouton-grand" disabled={chargement} aria-busy={chargement}>
                    {chargement ? 'Recherche…' : 'Rechercher'}
                  </button>
                </div>
                <p className="aide-instantanee">Les résultats se mettent à jour pendant que vous tapez.</p>
              </motion.form>
            ) : (
              <motion.form
                key="ia"
                className="recherche-ia"
                onSubmit={rechercheIa}
                initial={{ opacity: 0 }}
                animate={{ opacity: 1 }}
                exit={{ opacity: 0 }}
                transition={{ duration: 0.15 }}
              >
                <label htmlFor="r-demande">Décrivez votre trajet comme vous le diriez à un ami</label>
                <textarea
                  id="r-demande"
                  rows={2}
                  maxLength={300}
                  value={demande}
                  onChange={(e) => setDemande(e.target.value)}
                  placeholder="Je cherche un trajet de Bastia à Corte vendredi, pour 2 personnes, moins de 10 €"
                />
                <button type="submit" className="bouton bouton-grand" disabled={chargement || !demande.trim()} aria-busy={chargement}>
                  {chargement ? 'Analyse en cours…' : 'Trouver mon trajet'}
                </button>
              </motion.form>
            )}
          </AnimatePresence>
        </motion.div>
      </motion.section>

      <section className="page resultats" aria-busy={chargement}>
        <AnimatePresence>
          {compris && (
            <motion.div
              className="compris"
              initial={{ opacity: 0, y: -8 }}
              animate={{ opacity: 1, y: 0 }}
              exit={{ opacity: 0 }}
              transition={{ duration: 0.2 }}
            >
              <p><strong>Ce que l'assistant a compris :</strong> {compris.resume}</p>
              <ul>
                {compris.depart && <li>Départ : {compris.depart}</li>}
                {compris.arrivee && <li>Arrivée : {compris.arrivee}</li>}
                {compris.date && <li>{jourLong(compris.date + ' 00:00:00')}</li>}
                {compris.places_min > 0 && <li>{pluriel(compris.places_min, 'place')}</li>}
                {compris.prix_max > 0 && <li>{prix(compris.prix_max)} maximum</li>}
              </ul>
              <button type="button" className="lien-bouton" onClick={() => setMode('classique')}>Ajuster les filtres</button>
            </motion.div>
          )}
        </AnimatePresence>

        <div className="resultats-titre">
          <h2 aria-live="polite">{trajets === null ? 'Trajets à venir' : `${pluriel(trajets.length, 'trajet')} à venir`}</h2>
          {filtresActifs && (
            <button type="button" className="lien-bouton" onClick={toutAfficher}>Effacer les filtres</button>
          )}
        </div>

        {erreur && <p className="message message-erreur" role="alert">{erreur}</p>}

        <div className="resultats-grille">
          <CarteAccueil trajets={trajets || AUCUN} actif={actif} onActif={setActif} />

          <div className="resultats-liste">
            {/* Premier chargement : lignes squelettes. Ensuite, l'ancienne liste reste affichée, atténuée. */}
            {trajets === null && chargement && (
              <ul className="liste-trajets" aria-hidden="true">
                {[0, 1, 2, 3].map((i) => (
                  <li key={i} className="ligne-squelette"><span /><span /><span /><span /></li>
                ))}
              </ul>
            )}

            {trajets !== null && trajets.length === 0 && !erreur && !chargement && (
              <motion.div className="vide" initial={{ opacity: 0 }} animate={{ opacity: 1 }} transition={{ duration: 0.2 }}>
                <p>Aucun trajet ne correspond à cette recherche.</p>
                <p>Essayez une autre date, ou proposez vous-même ce trajet : d'autres voyageurs le cherchent peut-être.</p>
              </motion.div>
            )}

            {trajets && trajets.length > 0 && (
              <ul className={`liste-trajets${chargement ? ' en-cours' : ''}`}>
                <AnimatePresence mode="popLayout" initial={true}>
                  {trajets.map((t, i) => <LigneTrajet key={t.id} trajet={t} rang={i} allume={actif === t.id} onActif={setActif} />)}
                </AnimatePresence>
              </ul>
            )}
          </div>
        </div>
      </section>
    </>
  );
}
