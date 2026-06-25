import * as React from 'react';
import { useQuery } from '@tanstack/react-query';
import { StatsCards } from '../components/dashboard/StatsCards';
import { LineChartComponent } from '../components/dashboard/LineChart';
import { Card, CardContent, CardHeader, CardTitle } from '../components/ui/Card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '../components/ui/Table';
import { Badge } from '../components/ui/Badge';
import { api } from '../services/api';

const DashboardPage = () => {
  const mockChartData = [
    { name: 'Lun', value: 4000 },
    { name: 'Mar', value: 3000 },
    { name: 'Mer', value: 5000 },
    { name: 'Jeu', value: 4500 },
    { name: 'Ven', value: 6000 },
    { name: 'Sam', value: 5500 },
    { name: 'Dim', value: 7000 },
  ];

  const mockMovements = [
    { id: 1, productId: 1, productName: 'Ordinateur Portable', type: 'ENTREE', quantity: 5, date: '2024-01-15' },
    { id: 2, productId: 2, productName: 'Souris Sans Fil', type: 'SORTIE', quantity: 10, date: '2024-01-15' },
    { id: 3, productId: 3, productName: 'Écran 27"', type: 'ENTREE', quantity: 3, date: '2024-01-14' },
    { id: 4, productId: 4, productName: 'Clavier Mécanique', type: 'SORTIE', quantity: 8, date: '2024-01-14' },
    { id: 5, productId: 5, productName: 'Webcam HD', type: 'ENTREE', quantity: 15, date: '2024-01-13' },
  ];

  const { data: stats, isLoading: statsLoading } = useQuery({
    queryKey: ['dashboard-stats'],
    queryFn: () => api.getDashboardStats(),
  });

  const { data: chartData, isLoading: chartLoading } = useQuery({
    queryKey: ['dashboard-charts'],
    queryFn: () => api.getDashboardCharts(),
  });

  const { data: recentMovements, isLoading: movementsLoading } = useQuery({
    queryKey: ['recent-movements'],
    queryFn: () => api.getRecentMovements(),
  });

  const currentStats = stats;

  const currentChartData = Array.isArray(chartData) ? chartData : mockChartData;
  const currentMovements = Array.isArray(recentMovements) ? recentMovements : mockMovements;

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold text-gray-100">Dashboard</h1>
        <p className="text-gray-400 mt-1">Bienvenue sur votre tableau de bord de gestion de stock</p>
      </div>

      {statsLoading ? (
        <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
          {[...Array(4)].map((_, i) => (
            <Card key={i}>
              <CardHeader className="animate-pulse">
                <div className="h-4 bg-gray-700 rounded w-24" />
              </CardHeader>
              <CardContent>
                <div className="h-8 bg-gray-700 rounded w-20" />
              </CardContent>
            </Card>
          ))}
        </div>
      ) : (
        <StatsCards stats={currentStats} />
      )}

      <div className="grid gap-6 lg:grid-cols-2">
        <LineChartComponent
          title="Évolution de la valeur du stock"
          data={currentChartData}
        />

        <Card>
          <CardHeader>
            <CardTitle>Mouvements récents</CardTitle>
          </CardHeader>
          <CardContent>
            {movementsLoading ? (
              <div className="space-y-4">
                {[...Array(5)].map((_, i) => (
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
                    </TableRow>
                  </TableHeader>
                  <TableBody>
                    {currentMovements.map((movement: any) => (
                      <TableRow key={movement.id}>
                        <TableCell className="font-medium">{movement.productName || movement.product}</TableCell>
                        <TableCell>
                          <Badge variant={movement.type === 'ENTREE' ? 'success' : 'info'}>
                            {movement.type}
                          </Badge>
                        </TableCell>
                        <TableCell>{movement.quantity}</TableCell>
                        <TableCell className="text-gray-400">{movement.date || (movement.createdAt ? new Date(movement.createdAt).toLocaleDateString() : '')}</TableCell>
                      </TableRow>
                    ))}
                  </TableBody>
                </Table>
              </div>
            )}
          </CardContent>
        </Card>
      </div>
    </div>
  );
};

export { DashboardPage };
