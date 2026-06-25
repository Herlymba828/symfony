import * as React from 'react';
import { useQuery } from '@tanstack/react-query';
import { TrendingUp, TrendingDown } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '../components/ui/Card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '../components/ui/Table';
import { Badge } from '../components/ui/Badge';
import { api } from '../services/api';

const MovementsPage = () => {
  const mockMovements = [
    { id: 1, productId: 1, productName: 'Ordinateur Portable', type: 'ENTREE', quantity: 5, date: '2024-01-15 14:30', user: 'Admin' },
    { id: 2, productId: 2, productName: 'Souris Sans Fil', type: 'SORTIE', quantity: 10, date: '2024-01-15 12:15', user: 'Admin' },
    { id: 3, productId: 3, productName: 'Écran 27"', type: 'ENTREE', quantity: 3, date: '2024-01-14 16:45', user: 'Admin' },
    { id: 4, productId: 4, productName: 'Clavier Mécanique', type: 'SORTIE', quantity: 8, date: '2024-01-14 10:20', user: 'Admin' },
    { id: 5, productId: 5, productName: 'Webcam HD', type: 'ENTREE', quantity: 15, date: '2024-01-13 09:00', user: 'Admin' },
    { id: 6, productId: 6, productName: 'Casque Audio', type: 'SORTIE', quantity: 4, date: '2024-01-13 15:30', user: 'Admin' },
    { id: 7, productId: 7, productName: 'USB-C Hub', type: 'ENTREE', quantity: 20, date: '2024-01-12 11:00', user: 'Admin' },
    { id: 8, productId: 8, productName: 'Chargeur 65W', type: 'SORTIE', quantity: 6, date: '2024-01-12 14:15', user: 'Admin' },
  ];

  const { data: movements, isLoading } = useQuery({
    queryKey: ['movements'],
    queryFn: () => api.getMovements(),
  });

  const currentMovements = Array.isArray(movements) ? movements : mockMovements;

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold text-gray-100">Mouvements de stock</h1>
        <p className="text-gray-400 mt-1">Historique des entrées et sorties</p>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Historique des mouvements</CardTitle>
        </CardHeader>
        <CardContent>
          {isLoading ? (
            <div className="space-y-4">
              {[...Array(8)].map((_, i) => (
                <div key={i} className="flex items-center gap-4 animate-pulse">
                  <div className="h-10 w-10 rounded-full bg-gray-700" />
                  <div className="space-y-2 flex-1">
                    <div className="h-4 bg-gray-700 rounded w-3/4" />
                    <div className="h-3 bg-gray-700 rounded w-1/2" />
                  </div>
                </div>
              ))}
            </div>
          ) : (
            <div className="rounded-lg border border-gray-700/50">
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>Produit</TableHead>
                    <TableHead>Type</TableHead>
                    <TableHead>Quantité</TableHead>
                    <TableHead>Date</TableHead>
                    <TableHead>Utilisateur</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {currentMovements.map((movement: any) => (
                    <TableRow key={movement.id}>
                      <TableCell className="font-medium flex items-center gap-2">
                        {movement.type === 'ENTREE' ? (
                          <TrendingUp className="w-4 h-4 text-emerald-400" />
                        ) : (
                          <TrendingDown className="w-4 h-4 text-red-400" />
                        )}
                        {movement.productName || movement.product}
                      </TableCell>
                      <TableCell>
                        <Badge variant={movement.type === 'ENTREE' ? 'success' : 'info'}>
                          {movement.type}
                        </Badge>
                      </TableCell>
                      <TableCell>{movement.quantity}</TableCell>
                      <TableCell className="text-gray-400">{movement.date}</TableCell>
                      <TableCell className="text-gray-400">{movement.user}</TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </div>
          )}
        </CardContent>
      </Card>
    </div>
  );
};

export { MovementsPage };
