import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// Nom du dossier du projet dans htdocs (ShareWay, ShareWay-main...)
// Modifiable sans toucher au code : SHAREWAY_DIR=ShareWay-main npm run dev
const dossier = process.env.SHAREWAY_DIR || 'ShareWay';

export default defineConfig({
  plugins: [react()],
  base: './', // chemins relatifs : le build marche dans n'importe quel dossier
  server: {
    // En développement, React tourne sur http://localhost:5173.
    // Les appels à /api/... sont redirigés vers l'API PHP d'Apache (XAMPP) :
    // même origine pour le navigateur, donc les cookies de session fonctionnent.
    proxy: {
      '/api': {
        target: 'http://localhost',
        changeOrigin: true,
        rewrite: (chemin) => chemin.replace(/^\/api/, `/${dossier}/api/index.php`),
      },
    },
  },
});
