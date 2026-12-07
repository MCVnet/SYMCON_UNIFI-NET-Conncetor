<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/NetworkInstance.php';

class NetzwerkHardware extends MCVNetworkInstance
{
    protected const PREFIX = 'MCVNHW';
    protected const ENDPOINT = 'device';
    protected const FIELDS = ['Device' => '', 'DeviceType' => '', 'DeviceStatistics' => true];

    protected function readData(): array
    {
        $device = trim($this->ReadPropertyString('Device'));
        if ($device === '') {
            $devices = $this->query('devices');
            $type = $this->ReadPropertyString('DeviceType');
            return $type === '' ? $devices : array_values(array_filter(
                $devices, static fn (array $entry): bool => in_array($type, $entry['features'] ?? [], true)
            ));
        }
        $details = $this->query('device', $device);
        $result = ['device' => $details];
        if ($this->ReadPropertyBoolean('DeviceStatistics')) {
            $result['statistics'] = $this->query('statistics', $device);
        }
        return $result;
    }

    public function Refresh(): string
    {
        return $this->refreshData();
    }
}
