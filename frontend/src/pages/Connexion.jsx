import { useState } from 'react';
import { post } from '../api.js';
import { useApp } from '../contexte.jsx';
import { Lien, naviguer } from '../router.jsx';
import Champ from '../components/Champ.jsx';

export default function Connexion({ retour }) {
  const { setUtilisateur, notifier } = useApp();
  const [email, setEmail] = useState('');
  const [motDePasse, setMotDePasse] = useState('');
  const [erreur, setErreur] = useState('');
  const [envoi, setEnvoi] = useState(false);

  async function envoyer(e) {
    e.preventDefault();
    setEnvoi(true);
    setErreur('');
    try {
      const d = await post('/auth/connexion', { email, mot_de_passe: motDePasse });
      setUtilisateur(d.utilisateur);
      notifier(`Bonjour ${d.utilisateur.prenom} !`);
      // On ne suit que des chemins internes (commençant par /), jamais une adresse externe
      naviguer(retour && retour.startsWith('/') ? retour : '/');
    } catch (err) {
      setErreur(err.message);
      setEnvoi(false);
    }
  }

  return (
    <section className="page etroite carte-auth">
      <h1>Se connecter</h1>
      <form className="formulaire" onSubmit={envoyer}>
        <Champ label="Email" type="email" value={email} onChange={(e) => setEmail(e.target.value)} required autoComplete="email" />
        <Champ label="Mot de passe" type="password" value={motDePasse} onChange={(e) => setMotDePasse(e.target.value)} required autoComplete="current-password" />
        {erreur && <p className="message message-erreur" role="alert">{erreur}</p>}
        <button type="submit" className="bouton bouton-large" disabled={envoi}>{envoi ? 'Connexion…' : 'Se connecter'}</button>
      </form>
      <p>Pas encore de compte ? <Lien vers="/inscription">Créer un compte</Lien></p>
      <p className="aide">Compte de démonstration : lucas@shareway.test, mot de passe password123</p>
    </section>
  );
}
