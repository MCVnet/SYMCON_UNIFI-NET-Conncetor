<?php

declare(strict_types=1);

require_once __DIR__ . '/../Network API/NetworkInstance.php';

class MCVNetworkClientList extends MCVNetworkInstance
{
    protected const PREFIX = 'MCVNLIST';
    protected const ENDPOINT = '';
    protected const FIELDS = ['MacAddresses' => ''];

    protected const MAX_CLIENTS = 100;

    protected function readData(): array
    {
        return trim($this->ReadPropertyString('MacAddresses')) === '' ? $this->query('clients') : $this->selectedClients();
    }

    public function Refresh(): string
    {
        return $this->refreshData();
    }
}
