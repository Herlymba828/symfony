<?php

namespace App\Service;

use App\Entity\Tenant;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;

class RealTimeUpdateService
{
    public function __construct(private HubInterface $hub)
    {
    }

    public function sendDashboardUpdate(Tenant $tenant, array $data): void
    {
        $update = new Update(
            topics: ['/tenants/' . $tenant->getId() . '/dashboard'],
            data: json_encode($data),
            private: true
        );

        $this->hub->publish($update);
    }

    public function sendStockMovementAlert(Tenant $tenant, array $movement): void
    {
        $update = new Update(
            topics: ['/tenants/' . $tenant->getId() . '/stock'],
            data: json_encode($movement),
            private: true
        );

        $this->hub->publish($update);
    }
}
