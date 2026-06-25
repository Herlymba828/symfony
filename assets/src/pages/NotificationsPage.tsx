import * as React from 'react';
import { Bell, Check, Clock, AlertTriangle, Info } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '../components/ui/Card';
import { Button } from '../components/ui/Button';

const NotificationsPage = () => {
  const mockNotifications = [
    { id: 1, type: 'info', title: 'Nouveau ticket créé', message: 'Jean Dupont a créé un ticket : Problème avec réception stock', date: '2024-01-15 14:30', read: false },
    { id: 2, type: 'warning', title: 'Stock bas', message: 'Le produit "Souris Sans Fil" a moins de 10 unités en stock', date: '2024-01-15 12:15', read: false },
    { id: 3, type: 'success', title: 'Ticket résolu', message: 'Le ticket #123 a été résolu avec succès', date: '2024-01-14 16:45', read: true },
    { id: 4, type: 'info', title: 'Mise à jour système', message: 'Une nouvelle version du système est disponible', date: '2024-01-14 10:20', read: true },
    { id: 5, type: 'warning', title: 'Alerte SLA', message: 'Le ticket #124 dépasse le délai de réponse', date: '2024-01-13 09:00', read: true },
  ];

  const getIconForType = (type: string) => {
    switch (type) {
      case 'info':
        return <Info className="w-5 h-5 text-blue-400" />;
      case 'warning':
        return <AlertTriangle className="w-5 h-5 text-amber-400" />;
      case 'success':
        return <Check className="w-5 h-5 text-emerald-400" />;
      default:
        return <Bell className="w-5 h-5 text-gray-400" />;
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <div className="flex items-center gap-3">
          <Bell className="w-8 h-8 text-emerald-400" />
          <div>
            <h1 className="text-2xl font-bold text-gray-100">Notifications</h1>
            <p className="text-gray-400 mt-1">Gérez vos notifications système</p>
          </div>
        </div>
        <Button variant="ghost" size="sm">
          Marquer tout comme lu
        </Button>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Notifications récentes</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="space-y-3">
            {mockNotifications.map((notification) => (
              <div
                key={notification.id}
                className={`p-4 rounded-lg border transition-all cursor-pointer ${
                  notification.read
                    ? 'border-gray-700/50 bg-gray-800/30'
                    : 'border-emerald-500/30 bg-emerald-500/5'
                }`}
              >
                <div className="flex items-start gap-4">
                  <div className="mt-1">
                    {getIconForType(notification.type)}
                  </div>
                  <div className="flex-1">
                    <div className="flex items-center justify-between">
                      <h3 className="text-sm font-medium text-gray-100">
                        {notification.title}
                      </h3>
                      <div className="flex items-center gap-2">
                        {!notification.read && (
                          <span className="w-2 h-2 bg-emerald-500 rounded-full"></span>
                        )}
                        <span className="text-xs text-gray-500">
                          {notification.date}
                        </span>
                      </div>
                    </div>
                    <p className="text-sm text-gray-400 mt-1">
                      {notification.message}
                    </p>
                  </div>
                </div>
              </div>
            ))}
          </div>
        </CardContent>
      </Card>
    </div>
  );
};

export { NotificationsPage };
