<?php

declare(strict_types=1);

require_once __DIR__ . '/../Network API/NetworkInstance.php';

class MCVNetworkPoe extends MCVNetworkInstance
{
    protected const PREFIX = 'MCVNPOE';
    protected const ENDPOINT = 'device';
    protected const FIELDS = ['Device' => '', 'Port' => 1];

    protected function selection(): string
    {
        return trim($this->ReadPropertyString('Device'));
    }

    public function RestartPort(): string
    {
        return $this->execute(function (): void {
            $port = $this->ReadPropertyInteger('Port');
            if ($port < 1) {
                throw new InvalidArgumentException('Gültigen Portindex eingeben.');
            }
            $this->query('poe', $this->selection(), $port);
        });
    }

    public function Refresh(): string
    {
        return $this->refreshData();
    }
}
