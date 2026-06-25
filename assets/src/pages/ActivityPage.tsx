import * as React from 'react';
import { Activity } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '../components/ui/Card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '../components/ui/Table';
import { Badge } from '../components/ui/Badge';

const ActivityPage = () => {
  const mockActivity = [
    { id: 1, action: 'Création produit', details: 'Ordinateur Portable', user: 'Admin', date: '2024-01-15 14:30' },
    { id: 2, action: 'Mouvement stock', details: 'ENTREE: 5x Souris Sans Fil', user: 'Admin', date: '2024-01-15 12:15' },
    { id: 3, action: 'Mise à jour produit', details: 'Écran 27"', user: 'Admin', date: '2024-01-14 16:45' },
    { id: 4, action: 'Mouvement stock', details: 'SORTIE: 8x Clavier Mécanique', user: 'Admin', date: '2024-01-14 10:20' },
    { id: 5, action: 'Création produit', details: 'Webcam HD', user: 'Admin', date: '2024-01-13 09:00' },
    { id: 6, action: 'Suppression produit', details: 'Ancien modèle casque', user: 'Admin', date: '2024-01-13 08:30' },
  ];

  const getActionBadge = (action: string) => {
    if (action.includes('Création')) return <Badge variant="success">Création</Badge>;
    if (action.includes('Mise à jour')) return <Badge variant="info">Mise à jour</Badge>;
    if (action.includes('Mouvement')) return <Badge variant="warning">Mouvement</Badge>;
    if (action.includes('Suppression')) return <Badge variant="danger">Suppression</Badge>;
    return <Badge>Autre</Badge>;
  };

  return (
    <div className="space-y-6">
      <div className="flex items-center gap-3">
        <Activity className="w-8 h-8 text-emerald-400" />
        <div>
          <h1 className="text-2xl font-bold text-gray-100">Journal d'activité</h1>
          <p className="text-gray-400 mt-1">Historique complet des actions</p>
        </div>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Activité récente</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="rounded-lg border border-gray-700/50">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Action</TableHead>
                  <TableHead>Détails</TableHead>
                  <TableHead>Utilisateur</TableHead>
                  <TableHead>Date</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {mockActivity.map((item) => (
                  <TableRow key={item.id}>
                    <TableCell className="font-medium">
                      {getActionBadge(item.action)}
                    </TableCell>
                    <TableCell>{item.details}</TableCell>
                    <TableCell className="text-gray-400">{item.user}</TableCell>
                    <TableCell className="text-gray-400">{item.date}</TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </div>
        </CardContent>
      </Card>
    </div>
  );
};

export { ActivityPage };
