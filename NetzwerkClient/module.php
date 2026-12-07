<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/NetworkInstance.php';

class NetzwerkClient extends MCVNetworkInstance
{
    protected const PREFIX = 'MCVNCLIENT';
    protected const ENDPOINT = '';
    protected const FIELDS = ['MacAddresses' => '', 'ConnectionType' => '', 'NetworkData' => true, 'ConnectionData' => true];

    protected const MAX_CLIENTS = 1;

    protected function readData(): array
    {
        $client = $this->selectedClients()[0];
        $this->SetValue('Connected', $client['connected']);
        return $this->clientData($client);
    }

    public function Create(): void
    {
        parent::Create();
        $this->RegisterVariableBoolean('Connected', 'Verbunden', '~Switch');
    }

    public function Refresh(): string
    {
        return $this->refreshData();
    }
}
