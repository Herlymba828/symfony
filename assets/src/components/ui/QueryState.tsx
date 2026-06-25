import * as React from 'react';
import { RefreshCw, AlertCircle } from 'lucide-react';
import { Button } from './Button';

interface QueryStateProps {
  isLoading: boolean;
  isError: boolean;
  error?: Error | null;
  refetch?: () => void;
  children: React.ReactNode;
}

const QueryState = ({
  isLoading,
  isError,
  error,
  refetch,
  children,
}: QueryStateProps) => {
  if (isLoading) {
    return (
      <div className="min-h-[400px] flex flex-col items-center justify-center text-gray-400">
        <RefreshCw className="w-10 h-10 animate-spin text-emerald-400 mb-4" />
        <p>Chargement en cours...</p>
      </div>
    );
  }

  if (isError) {
    return (
      <div className="min-h-[400px] flex flex-col items-center justify-center text-center space-y-4">
        <AlertCircle className="w-12 h-12 text-red-500" />
        <div>
          <h3 className="text-lg font-semibold text-gray-100">
            Impossible de charger les données
          </h3>
          <p className="text-gray-400 mt-1">
            {error?.message || 'Une erreur inattendue est survenue'}
          </p>
        </div>
        {refetch && (
          <Button onClick={refetch}>
            Réessayer
          </Button>
        )}
      </div>
    );
  }

  return <>{children}</>;
};

export { QueryState };