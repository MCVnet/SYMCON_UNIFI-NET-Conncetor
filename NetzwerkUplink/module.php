<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/NetworkInstance.php';

class NetzwerkUplink extends MCVNetworkInstance
{
    protected const PREFIX = 'MCVNWAN';
    protected const ENDPOINT = '';
    protected const FIELDS = ['Device' => '', 'WanInterfaces' => true, 'UplinkStatistics' => true, 'ApplicationVersion' => false];


    protected function readData(): array
    {
        $result = [];
        if ($this->ReadPropertyBoolean('WanInterfaces')) {
            $result['wanInterfaces'] = $this->query('wans');
        }
        if ($this->ReadPropertyBoolean('ApplicationVersion')) {
            $result['applicationVersion'] = $this->query('info')['applicationVersion'] ?? null;
        }
        $device = trim($this->ReadPropertyString('Device'));
        if ($device !== '' && $this->ReadPropertyBoolean('UplinkStatistics')) {
            $result['gatewayUplink'] = $this->query('statistics', $device)['uplink'] ?? null;
        }
        return $result;
    }

    public function Refresh(): string
    {
        return $this->refreshData();
    }
}
