<?php

declare(strict_types=1);

require_once __DIR__ . '/../Network API/NetworkInstance.php';

class MCVNetworkPresence extends MCVNetworkInstance
{
    protected const PREFIX = 'MCVNPRES';
    protected const ENDPOINT = '';
    protected const FIELDS = ['MacAddresses' => ''];


    protected const MAX_CLIENTS = 100;

    public function Create()
    {
        parent::Create();
        $this->RegisterVariableBoolean('Present', 'Mindestens ein Gerät anwesend', '~Presence');
        $this->RegisterVariableInteger('PresentCount', 'Verbundene Geräte');
    }

    protected function readData(): array
    {
        $clients = $this->selectedClients();
        $count = count(array_filter($clients, static fn (array $client): bool => $client['connected']));
        $this->SetValue('Present', $count > 0);
        $this->SetValue('PresentCount', $count);
        return $clients;
    }

    public function Refresh(): string
    {
        return $this->refreshData();
    }
}
