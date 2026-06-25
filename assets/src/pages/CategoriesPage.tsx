import * as React from 'react';
import { useQuery } from '@tanstack/react-query';
import { Tag, Plus } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { QueryState } from '../components/ui/QueryState';
import { api } from '../services/api';

const CategoriesPage = () => {
  const { data: categories, isLoading, isError, error, refetch } = useQuery({
    queryKey: ['categories'],
    queryFn: api.getCategories,
  });

  const currentCategories = categories || [];

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <div className="flex items-center gap-3">
          <Tag className="w-8 h-8 text-emerald-400" />
          <div>
            <h1 className="text-2xl font-bold text-gray-100">Catégories</h1>
            <p className="text-gray-400 mt-1">Gérez les catégories de produits</p>
          </div>
        </div>
        <Button>
          <Plus className="w-4 h-4 mr-2" />
          Nouvelle catégorie
        </Button>
      </div>

      <QueryState
        isLoading={isLoading}
        isError={isError}
        error={error}
        refetch={refetch}
      >
        <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
          {currentCategories.map((category) => (
            <Card key={category.id} className="glass border border-gray-700/50">
              <CardHeader className="pb-2">
                <div className="flex items-center gap-3">
                  <div
                    className="w-10 h-10 rounded-xl flex items-center justify-center"
                    style={{ backgroundColor: category.color || '#10b981' }}
                  >
                    <Tag className="w-5 h-5 text-white" />
                  </div>
                  <div className="flex-1">
                    <CardTitle className="text-lg font-bold text-gray-100">{category.name}</CardTitle>
                    <p className="text-xs text-gray-500">
                      {/* We'll add product count later with a relation or separate query */}
                      0 produits
                    </p>
                  </div>
                  {category.active ? (
                    <div className="w-2 h-2 rounded-full bg-emerald-500" />
                  ) : (
                    <div className="w-2 h-2 rounded-full bg-gray-500" />
                  )}
                </div>
              </CardHeader>
              <CardContent>
                {category.description && (
                  <p className="text-sm text-gray-400 mb-4">{category.description}</p>
                )}
                <div className="flex gap-2">
                  <Button variant="ghost" size="sm" className="flex-1">
                    Modifier
                  </Button>
                  <Button variant="ghost" size="sm" className="text-red-400 hover:text-red-300 hover:bg-red-500/10">
                    Supprimer
                  </Button>
                </div>
              </CardContent>
            </Card>
          ))}
        </div>
      </QueryState>
    </div>
  );
};

export { CategoriesPage };