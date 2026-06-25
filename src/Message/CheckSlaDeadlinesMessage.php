<?php

namespace App\Message;

/**
 * Message planifié (Scheduler ou cron) pour vérifier les SLA expirés.
 * Dispatché toutes les minutes par la commande CheckStockAlertsCommand ou un scheduler.
 * Scanne tous les tickets actifs et dispatche SlaBreachMessage si nécessaire.
 */
final class CheckSlaDeadlinesMessage
{
    public function __construct(
        public readonly \DateTimeImmutable $checkedAt = new \DateTimeImmutable(),
    ) {
    }
}
