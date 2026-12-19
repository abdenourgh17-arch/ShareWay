// Bulle de discussion avec l'assistant IA (Claude), disponible sur toutes les pages
import { useEffect, useRef, useState } from 'react';
import { AnimatePresence, motion } from 'framer-motion';
import { post } from '../api.js';

const ACCUEIL = {
  role: 'assistant',
  content: "Bonjour ! Je peux vous aider à trouver un trajet ou à utiliser ShareWay. Que cherchez-vous ?",
};

export default function Assistant() {
  const [ouvert, setOuvert] = useState(false);
  const [messages, setMessages] = useState([ACCUEIL]);
  const [texte, setTexte] = useState('');
  const [attente, setAttente] = useState(false);
  const [erreur, setErreur] = useState('');
  const fin = useRef(null);
  const saisie = useRef(null);

  useEffect(() => {
    fin.current?.scrollIntoView({ block: 'end' });
  }, [messages, attente]);

  useEffect(() => {
    if (ouvert) saisie.current?.focus();
  }, [ouvert]);

  async function envoyer(e) {
    e.preventDefault();
    const question = texte.trim();
    if (!question || attente) return;

    const suite = [...messages, { role: 'user', content: question }];
    setMessages(suite);
    setTexte('');
    setErreur('');
    setAttente(true);
    try {
      // On n'envoie pas le message d'accueil (il ne vient pas de l'IA)
      const { reponse } = await post('/ia/chat', { messages: suite.slice(1) });
      setMessages([...suite, { role: 'assistant', content: reponse }]);
    } catch (err) {
      setErreur(err.message);
    } finally {
      setAttente(false);
    }
  }

  return (
    <div className="assistant">
      <AnimatePresence>
      {ouvert && (
        <motion.section
          className="assistant-panneau"
          aria-label="Assistant ShareWay"
          style={{ transformOrigin: 'bottom right' }}
          initial={{ opacity: 0, scale: 0.94, y: 12 }}
          animate={{ opacity: 1, scale: 1, y: 0 }}
          exit={{ opacity: 0, scale: 0.96, y: 8 }}
          transition={{ duration: 0.2, ease: 'easeOut' }}
        >
          <header>
            <div>
              <h2>Assistant ShareWay</h2>
              <p>Réponses générées par IA</p>
            </div>
            <button type="button" className="fermer" onClick={() => setOuvert(false)} aria-label="Fermer l'assistant">×</button>
          </header>
          <ol className="assistant-messages" aria-live="polite">
            {messages.map((m, i) => (
              <motion.li
                key={i}
                className={`bulle bulle-${m.role}`}
                initial={{ opacity: 0, y: 6 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ duration: 0.18 }}
              >
                {m.content}
              </motion.li>
            ))}
            {attente && (
              <li className="bulle bulle-assistant bulle-attente">
                <span className="sr-only">L'assistant écrit…</span>
                <span className="points-attente" aria-hidden="true"><i /><i /><i /></span>
              </li>
            )}
            {erreur && <li className="bulle bulle-erreur">{erreur}</li>}
            <li ref={fin} aria-hidden="true" />
          </ol>
          <form onSubmit={envoyer} className="assistant-saisie">
            <label htmlFor="assistant-texte" className="sr-only">Votre message</label>
            <input
              id="assistant-texte"
              ref={saisie}
              value={texte}
              onChange={(e) => setTexte(e.target.value)}
              placeholder="Ex. : un trajet vers Corte demain ?"
              maxLength={1000}
              autoComplete="off"
            />
            <button type="submit" className="bouton" disabled={attente || !texte.trim()}>Envoyer</button>
          </form>
        </motion.section>
      )}
      </AnimatePresence>
      <button
        type="button"
        className="assistant-bouton"
        onClick={() => setOuvert(!ouvert)}
        aria-expanded={ouvert}
      >
        {ouvert ? 'Fermer' : 'Une question ?'}
      </button>
    </div>
  );
}
