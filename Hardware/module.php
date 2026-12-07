<?php

declare(strict_types=1);

require_once __DIR__ . '/../Network API/NetworkInstance.php';

class MCVNetworkHardware extends MCVNetworkInstance
{
    protected const PREFIX = 'MCVNHW';
    protected const ENDPOINT = 'device';
    protected const FIELDS = ['Device' => ''];

    protected function readData(): array
    {
        $device = trim($this->ReadPropertyString('Device'));
        if ($device === '') {
            return $this->query('devices');
        }
        $details = $this->query('device', $device);
        return ['device' => $details, 'statistics' => $this->query('statistics', $device)];
    }

    public function Refresh(): string
    {
        return $this->refreshData();
    }
}
