import * as React from 'react';
import { useQuery } from '@tanstack/react-query';
import { Ticket, Clock, CheckCircle, AlertCircle, Plus } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '../components/ui/Card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '../components/ui/Table';
import { Badge } from '../components/ui/Badge';
import { Button } from '../components/ui/Button';
import { api } from '../services/api';
import { PermissionGate } from '../components/auth/PermissionGate';

const mockTickets = [
  { id: 1, title: 'Problème avec réception stock', status: 'OPEN', priority: 'HIGH', date: '2024-01-15', user: 'Jean Dupont' },
  { id: 2, title: 'Demande de réapprovisionnement', status: 'IN_PROGRESS', priority: 'MEDIUM', date: '2024-01-14', user: 'Marie Martin' },
  { id: 3, title: 'Erreur dans l\'inventaire', status: 'CLOSED', priority: 'LOW', date: '2024-01-13', user: 'Pierre Bernard' },
  { id: 4, title: 'Produit manquant', status: 'OPEN', priority: 'HIGH', date: '2024-01-12', user: 'Sophie Petit' },
  { id: 5, title: 'Demande d\'information', status: 'CLOSED', priority: 'LOW', date: '2024-01-11', user: 'Lucas Moreau' },
];

const TicketsPage = () => {
  const { data: tickets, isLoading } = useQuery({
    queryKey: ['tickets'],
    queryFn: () => api.getTickets(),
  });

  const currentTickets = Array.isArray(tickets) ? tickets : mockTickets;

  const getStatusIcon = (status: string) => {
    switch (status) {
      case 'OPEN':
        return <AlertCircle className="w-4 h-4 text-red-400" />;
      case 'IN_PROGRESS':
        return <Clock className="w-4 h-4 text-amber-400" />;
      case 'CLOSED':
        return <CheckCircle className="w-4 h-4 text-emerald-400" />;
      default:
        return <Ticket className="w-4 h-4 text-gray-400" />;
    }
  };

  const getStatusBadge = (status: string) => {
    switch (status) {
      case 'OPEN':
        return <Badge variant="danger">Ouvert</Badge>;
      case 'IN_PROGRESS':
        return <Badge variant="warning">En cours</Badge>;
      case 'CLOSED':
        return <Badge variant="success">Fermé</Badge>;
      default:
        return <Badge>Inconnu</Badge>;
    }
  };

  const getPriorityBadge = (priority: string) => {
    switch (priority) {
      case 'HIGH':
        return <Badge variant="danger">Haute</Badge>;
      case 'MEDIUM':
        return <Badge variant="warning">Moyenne</Badge>;
      case 'LOW':
        return <Badge variant="info">Basse</Badge>;
      default:
        return <Badge>Inconnu</Badge>;
    }
  };

  // Count active tickets same way as Admin (exclude CLOSED and REJECTED)
  const activeTickets = currentTickets.filter((t: any) => 
    t.status !== 'CLOSED' && t.status !== 'REJECTED'
  ).length;
  const openTickets = currentTickets.filter((t: any) => t.status === 'OPEN').length;
  const inProgressTickets = currentTickets.filter((t: any) => t.status === 'IN_PROGRESS').length;
  const closedTickets = currentTickets.filter((t: any) => t.status === 'CLOSED').length;

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-100">Tickets</h1>
          <p className="text-gray-400 mt-1">Gérez les demandes et les problèmes</p>
        </div>
        <PermissionGate minimumRole="ROLE_USER">
          <Button>
            <Plus className="w-4 h-4 mr-2" />
            Nouveau ticket
          </Button>
        </PermissionGate>
      </div>

      <div className="grid gap-4 md:grid-cols-3">
        <Card>
          <CardHeader className="pb-2">
            <CardTitle className="text-sm text-gray-400">Ouverts</CardTitle>
          </CardHeader>
          <CardContent>
            <div className="text-2xl font-bold text-red-400">{openTickets}</div>
          </CardContent>
        </Card>
        <Card>
          <CardHeader className="pb-2">
            <CardTitle className="text-sm text-gray-400">En cours</CardTitle>
          </CardHeader>
          <CardContent>
            <div className="text-2xl font-bold text-amber-400">{inProgressTickets}</div>
          </CardContent>
        </Card>
        <Card>
          <CardHeader className="pb-2">
            <CardTitle className="text-sm text-gray-400">Fermés</CardTitle>
          </CardHeader>
          <CardContent>
            <div className="text-2xl font-bold text-emerald-400">{closedTickets}</div>
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Liste des tickets</CardTitle>
        </CardHeader>
        <CardContent>
          {isLoading ? (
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
                    <TableHead>Ticket</TableHead>
                    <TableHead>Statut</TableHead>
                    <TableHead>Priorité</TableHead>
                    <TableHead>Date</TableHead>
                    <TableHead>Créé par</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {currentTickets.map((ticket: any) => (
                    <TableRow key={ticket.id}>
                      <TableCell className="font-medium flex items-center gap-2">
                        {getStatusIcon(ticket.status)}
                        {ticket.title}
                      </TableCell>
                      <TableCell>{getStatusBadge(ticket.status)}</TableCell>
                      <TableCell>{getPriorityBadge(ticket.priority)}</TableCell>
                      <TableCell className="text-gray-400">{ticket.date}</TableCell>
                      <TableCell className="text-gray-400">{ticket.user}</TableCell>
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

export { TicketsPage };
