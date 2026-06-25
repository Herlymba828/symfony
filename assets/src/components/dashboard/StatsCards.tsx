import * as React from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '../ui/Card';
import { cn } from '../../lib/utils';
import { Package, TrendingUp, AlertTriangle, DollarSign, PackageOpen } from 'lucide-react';

interface StatCardProps {
  title: string;
  value: string | number;
  change?: string;
  trend?: 'up' | 'down';
  icon: React.ElementType;
  color?: 'emerald' | 'blue' | 'amber' | 'red';
}

const StatCard = ({ title, value, change, trend, icon: Icon, color = 'emerald' }: StatCardProps) => {
  const colors = {
    emerald: 'bg-emerald-500/20 text-emerald-400',
    blue: 'bg-blue-500/20 text-blue-400',
    amber: 'bg-amber-500/20 text-amber-400',
    red: 'bg-red-500/20 text-red-400',
  };

  return (
    <Card className="glass-hover">
      <CardHeader className="flex flex-row items-center justify-between pb-2">
        <CardTitle className="text-sm font-medium text-gray-400">{title}</CardTitle>
        <div className={cn('p-2 rounded-lg', colors[color])}>
          <Icon className="h-4 w-4" />
        </div>
      </CardHeader>
      <CardContent>
        <div className="text-2xl font-bold text-gray-100">{value}</div>
        {change && (
          <p className={cn(
            'text-xs mt-1 flex items-center gap-1',
            trend === 'up' ? 'text-emerald-400' : 'text-red-400'
          )}>
            {trend === 'up' ? '↑' : '↓'} {change}
          </p>
        )}
      </CardContent>
    </Card>
  );
};

const StatsCards = ({ stats }: { stats?: any }) => {
  return (
    <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
      <StatCard
        title="Total Produits"
        value={stats?.totalProducts || 0}
        change="+12%"
        trend="up"
        icon={Package}
        color="emerald"
      />
      <StatCard
        title="Valeur du Stock"
        value={`€${stats?.totalValue?.toLocaleString() || 0}`}
        change="+8.5%"
        trend="up"
        icon={DollarSign}
        color="blue"
      />
      <StatCard
        title="Stock Bas"
        value={stats?.lowStock || 0}
        change="Alerte"
        trend="down"
        icon={AlertTriangle}
        color="amber"
      />
      <StatCard
        title="Mouvements Aujourd'hui"
        value={stats?.todayMovements || 0}
        change="+5%"
        trend="up"
        icon={TrendingUp}
        color="emerald"
      />
    </div>
  );
};

export { StatsCards };
