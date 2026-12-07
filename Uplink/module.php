<?php

declare(strict_types=1);

require_once __DIR__ . '/../Network API/NetworkInstance.php';

class MCVNetworkUplink extends MCVNetworkInstance
{
    protected const PREFIX = 'MCVNWAN';
    protected const ENDPOINT = '';
    protected const FIELDS = ['Device' => ''];


    protected function readData(): array
    {
        $result = ['wanInterfaces' => $this->query('wans')];
        $device = trim($this->ReadPropertyString('Device'));
        if ($device !== '') {
            $result['gatewayUplink'] = $this->query('statistics', $device)['uplink'] ?? null;
        }
        return $result;
    }

    public function Refresh(): string
    {
        return $this->refreshData();
    }
}
