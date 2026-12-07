<?php

declare(strict_types=1);

require_once __DIR__ . '/../Network API/NetworkInstance.php';

class MCVNetworkClient extends MCVNetworkInstance
{
    protected const PREFIX = 'MCVNCLIENT';
    protected const ENDPOINT = '';
    protected const FIELDS = ['MacAddresses' => ''];

    protected const MAX_CLIENTS = 1;

    protected function readData(): array
    {
        $client = $this->selectedClients()[0];
        $this->SetValue('Connected', $client['connected']);
        return $client;
    }

    public function Create()
    {
        parent::Create();
        $this->RegisterVariableBoolean('Connected', 'Verbunden', '~Switch');
    }

    public function Refresh(): string
    {
        return $this->refreshData();
    }
}
