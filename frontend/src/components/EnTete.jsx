import { useEffect, useState } from 'react';
import { useApp } from '../contexte.jsx';
import { Lien, naviguer, useRoute } from '../router.jsx';
import { post } from '../api.js';

export default function EnTete() {
  const { utilisateur, setUtilisateur, notifier } = useApp();
  const { chemin } = useRoute();
  const actif = (c) => (chemin === c ? 'page' : undefined);
  const [menuOuvert, setMenuOuvert] = useState(false);

  // Sur mobile, le menu se referme quand on change de page
  useEffect(() => setMenuOuvert(false), [chemin]);

  async function deconnecter() {
    await post('/auth/deconnexion').catch(() => {});
    setUtilisateur(null);
    notifier('Vous êtes déconnecté.');
    naviguer('/');
  }

  return (
    <header className="entete">
      <Lien vers="/" className="logo" aria-label="ShareWay, accueil">
        <span className="logo-route" aria-hidden="true"><i /><i /></span>
        ShareWay
      </Lien>
      <button
        type="button"
        className="menu-bouton"
        aria-expanded={menuOuvert}
        aria-controls="menu-principal"
        onClick={() => setMenuOuvert(!menuOuvert)}
      >
        {menuOuvert ? 'Fermer' : 'Menu'}
      </button>
      <nav id="menu-principal" aria-label="Navigation principale" className={menuOuvert ? 'ouvert' : undefined}>
        <Lien vers="/" aria-current={actif('/')}>Rechercher</Lien>
        <Lien vers="/proposer" aria-current={actif('/proposer')}>Proposer un trajet</Lien>
        {utilisateur ? (
          <>
            <Lien vers="/compte" aria-current={actif('/compte')}>Mon compte</Lien>
            <button type="button" className="lien-bouton" onClick={deconnecter}>Se déconnecter</button>
          </>
        ) : (
          <>
            <Lien vers="/connexion" aria-current={actif('/connexion')}>Se connecter</Lien>
            <Lien vers="/inscription" className="bouton bouton-petit">Créer un compte</Lien>
          </>
        )}
      </nav>
    </header>
  );
}
