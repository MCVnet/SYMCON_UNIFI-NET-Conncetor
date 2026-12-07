<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/NetworkInstance.php';

class NetzwerkAnwesenheit extends MCVNetworkInstance
{
    protected const PREFIX = 'MCVNPRES';
    protected const ENDPOINT = '';
    protected const FIELDS = ['MacAddresses' => '', 'ConnectionType' => '', 'UpdatePresence' => true];


    protected const MAX_CLIENTS = 100;

    public function Create(): void
    {
        parent::Create();
        $this->RegisterVariableBoolean('Present', 'Mindestens ein Gerät anwesend', '~Presence');
        $this->RegisterVariableInteger('PresentCount', 'Verbundene Geräte');
    }

    protected function readData(): array
    {
        $clients = $this->selectedClients();
        $count = count(array_filter($clients, static fn (array $client): bool => $client['connected']));
        if ($this->ReadPropertyBoolean('UpdatePresence')) {
            $this->SetValue('Present', $count > 0);
        }
        $this->SetValue('PresentCount', $count);
        return $clients;
    }

    public function Refresh(): string
    {
        return $this->refreshData();
    }
}
