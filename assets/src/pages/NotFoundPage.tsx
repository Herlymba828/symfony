import * as React from 'react';
import { useNavigate } from 'react-router-dom';
import { Home } from 'lucide-react';
import { Button } from '../components/ui/Button';

const NotFoundPage = () => {
  const navigate = useNavigate();

  return (
    <div className="min-h-screen flex flex-col items-center justify-center text-gray-100 bg-gray-950 p-4">
      <div className="max-w-md w-full text-center space-y-6">
        <div className="text-9xl font-black text-emerald-400 opacity-20">404</div>
        <div>
          <h1 className="text-3xl font-bold mb-2">Page non trouvée</h1>
          <p className="text-gray-400">
            La page que vous cherchez n'existe pas ou a été déplacée.
          </p>
        </div>
        <div className="flex flex-col sm:flex-row gap-3 justify-center">
          <Button onClick={() => navigate('/')}>
            <Home className="w-4 h-4 mr-2" />
            Retour à l'accueil
          </Button>
          <Button variant="ghost" onClick={() => navigate(-1)}>
            Retour en arrière
          </Button>
        </div>
      </div>
    </div>
  );
};

export { NotFoundPage };