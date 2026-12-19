import { AnimatePresence, MotionConfig, motion } from 'framer-motion';
import { FournisseurApp, useApp } from './contexte.jsx';
import { Lien, useRoute } from './router.jsx';
import EnTete from './components/EnTete.jsx';
import Assistant from './components/Assistant.jsx';
import Accueil from './pages/Accueil.jsx';
import DetailsTrajet from './pages/DetailsTrajet.jsx';
import Proposer from './pages/Proposer.jsx';
import Connexion from './pages/Connexion.jsx';
import Inscription from './pages/Inscription.jsx';
import Compte from './pages/Compte.jsx';

// Choisit la page à afficher selon l'URL (#/..., voir router.jsx)
function Page({ chemin, params }) {
  const details = chemin.match(/^\/trajets\/(\d+)$/);
  if (details) return <DetailsTrajet id={Number(details[1])} />;

  switch (chemin) {
    case '/':
      return <Accueil params={params} />;
    case '/proposer':
      return <Proposer />;
    case '/connexion':
      return <Connexion retour={params.get('retour')} />;
    case '/inscription':
      return <Inscription />;
    case '/compte':
      return <Compte />;
    default:
      return (
        <section className="page etroite">
          <h1>Page introuvable</h1>
          <p>Cette adresse ne correspond à aucune page de ShareWay.</p>
          <Lien vers="/" className="bouton">Rechercher un trajet</Lien>
        </section>
      );
  }
}

// Transition douce entre les pages : l'ancienne s'efface, la nouvelle glisse légèrement
function Pages() {
  const { chemin, params } = useRoute();
  const { pret } = useApp();

  if (!pret) return <p className="chargement">Chargement…</p>;

  return (
    <AnimatePresence mode="wait" initial={false}>
      <motion.div
        key={chemin}
        initial={{ opacity: 0, y: 8 }}
        animate={{ opacity: 1, y: 0 }}
        exit={{ opacity: 0 }}
        transition={{ duration: 0.18, ease: 'easeOut' }}
      >
        <Page chemin={chemin} params={params} />
      </motion.div>
    </AnimatePresence>
  );
}

export default function App() {
  return (
    // reducedMotion="user" : si l'utilisateur a demandé moins d'animations (réglage du système),
    // Framer Motion supprime les déplacements automatiquement.
    <MotionConfig reducedMotion="user">
      <FournisseurApp>
        <a className="aller-contenu" href="#contenu" onClick={(e) => { e.preventDefault(); document.getElementById('contenu')?.focus(); }}>
          Aller au contenu
        </a>
        <EnTete />
        <main id="contenu" tabIndex={-1}>
          <Pages />
        </main>
        <footer className="pied">
          <p>ShareWay, projet étudiant de covoiturage. Les suggestions de l'assistant sont générées par IA et peuvent contenir des erreurs. Cartes © contributeurs OpenStreetMap.</p>
        </footer>
        <Assistant />
      </FournisseurApp>
    </MotionConfig>
  );
}
