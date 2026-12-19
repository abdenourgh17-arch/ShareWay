// Mini-routeur basé sur le "hash" de l'URL : index.html#/trajets/3
// Avantage : aucune configuration du serveur Apache n'est nécessaire.
import { useEffect, useState } from 'react';

function lireHash() {
  const brut = window.location.hash.slice(1) || '/';
  const [chemin, recherche = ''] = brut.split('?');
  return { chemin, params: new URLSearchParams(recherche) };
}

export function useRoute() {
  const [route, setRoute] = useState(lireHash);

  useEffect(() => {
    const surChangement = () => {
      setRoute(lireHash());
      window.scrollTo(0, 0);
    };
    window.addEventListener('hashchange', surChangement);
    return () => window.removeEventListener('hashchange', surChangement);
  }, []);

  return route;
}

export function naviguer(vers) {
  window.location.hash = vers;
}

export function Lien({ vers, children, ...reste }) {
  return (
    <a href={'#' + vers} {...reste}>
      {children}
    </a>
  );
}
