<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/NetworkInstance.php';

class NetzwerkClientliste extends MCVNetworkInstance
{
    protected const PREFIX = 'MCVNLIST';
    protected const ENDPOINT = '';
    protected const FIELDS = ['MacAddresses' => '', 'ConnectionType' => '', 'NetworkData' => true, 'ConnectionData' => true];

    protected const MAX_CLIENTS = 100;

    protected function readData(): array
    {
        $clients = trim($this->ReadPropertyString('MacAddresses')) === '' ? array_values(array_filter($this->query('clients'), [$this, 'clientMatchesType']))
            : $this->selectedClients();
        return array_map(fn (array $client): array => $this->clientData($client), $clients);
    }

    public function Refresh(): string
    {
        return $this->refreshData();
    }
}
