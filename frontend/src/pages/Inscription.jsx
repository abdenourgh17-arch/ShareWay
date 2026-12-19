import { useState } from 'react';
import { post } from '../api.js';
import { useApp } from '../contexte.jsx';
import { Lien, naviguer } from '../router.jsx';
import Champ from '../components/Champ.jsx';

export default function Inscription() {
  const { setUtilisateur, notifier } = useApp();
  const [f, setF] = useState({ prenom: '', nom: '', email: '', telephone: '', mot_de_passe: '', confirmation: '' });
  const [erreurs, setErreurs] = useState([]);
  const [envoi, setEnvoi] = useState(false);

  const changer = (e) => setF({ ...f, [e.target.name]: e.target.value });

  async function envoyer(e) {
    e.preventDefault();
    if (f.mot_de_passe !== f.confirmation) {
      setErreurs(['Les deux mots de passe ne correspondent pas.']);
      return;
    }
    setEnvoi(true);
    setErreurs([]);
    try {
      const d = await post('/auth/inscription', f);
      setUtilisateur(d.utilisateur);
      notifier(`Bienvenue sur ShareWay, ${d.utilisateur.prenom} !`);
      naviguer('/');
    } catch (err) {
      setErreurs([err.message]);
      setEnvoi(false);
    }
  }

  return (
    <section className="page etroite carte-auth">
      <h1>Créer un compte</h1>
      <form className="formulaire" onSubmit={envoyer}>
        <div className="rangee">
          <Champ label="Prénom" name="prenom" value={f.prenom} onChange={changer} required autoComplete="given-name" />
          <Champ label="Nom" name="nom" value={f.nom} onChange={changer} required autoComplete="family-name" />
        </div>
        <Champ label="Email" type="email" name="email" value={f.email} onChange={changer} required autoComplete="email" />
        <Champ label="Téléphone (facultatif)" type="tel" name="telephone" value={f.telephone} onChange={changer} autoComplete="tel" />
        <Champ label="Mot de passe" type="password" name="mot_de_passe" value={f.mot_de_passe} onChange={changer} required minLength={6} autoComplete="new-password" aide="6 caractères minimum." />
        <Champ label="Confirmer le mot de passe" type="password" name="confirmation" value={f.confirmation} onChange={changer} required autoComplete="new-password" />
        {erreurs.map((m) => <p key={m} className="message message-erreur" role="alert">{m}</p>)}
        <button type="submit" className="bouton bouton-large" disabled={envoi}>{envoi ? 'Création…' : 'Créer mon compte'}</button>
      </form>
      <p>Déjà inscrit ? <Lien vers="/connexion">Se connecter</Lien></p>
    </section>
  );
}
