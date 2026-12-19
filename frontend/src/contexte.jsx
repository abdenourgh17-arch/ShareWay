// Données partagées par toute l'application : utilisateur connecté et messages (toasts)
import { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { AnimatePresence, motion } from 'framer-motion';
import { get } from './api.js';

const Contexte = createContext(null);

export function FournisseurApp({ children }) {
  const [utilisateur, setUtilisateur] = useState(null);
  const [pret, setPret] = useState(false);
  const [toast, setToast] = useState(null);

  // Au chargement : demander à l'API qui est connecté (session PHP)
  useEffect(() => {
    get('/auth/moi')
      .then((d) => setUtilisateur(d.utilisateur))
      .catch(() => setUtilisateur(null))
      .finally(() => setPret(true));
  }, []);

  const notifier = useCallback((message, type = 'succes') => {
    setToast({ message, type, id: Date.now() });
  }, []);

  useEffect(() => {
    if (!toast) return;
    const minuteur = setTimeout(() => setToast(null), 4000);
    return () => clearTimeout(minuteur);
  }, [toast]);

  return (
    <Contexte.Provider value={{ utilisateur, setUtilisateur, pret, notifier }}>
      {children}
      <AnimatePresence>
        {toast && (
          <motion.div
            className={`toast toast-${toast.type}`}
            role="status"
            key={toast.id}
            initial={{ opacity: 0, y: 12 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: 8 }}
            transition={{ duration: 0.2 }}
          >
            {toast.message}
          </motion.div>
        )}
      </AnimatePresence>
    </Contexte.Provider>
  );
}

export const useApp = () => useContext(Contexte);
