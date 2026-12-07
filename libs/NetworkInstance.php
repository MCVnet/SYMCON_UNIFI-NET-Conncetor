<?php

declare(strict_types=1);

require_once __DIR__ . '/NetworkApi.php';

abstract class MCVNetworkInstance extends IPSModule
{
    protected const ENDPOINT = '';
    protected const FIELDS = [];

    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyInteger('Gateway', 0);
        $this->RegisterPropertyInteger('Interval', 60);
        foreach (static::FIELDS as $name => $default) {
            if (is_bool($default)) {
                $this->RegisterPropertyBoolean($name, $default);
            } elseif (is_int($default)) {
                $this->RegisterPropertyInteger($name, $default);
            } else {
                $this->RegisterPropertyString($name, $default);
            }
        }
        $this->RegisterVariableString('Result', 'Daten (JSON)');
        $this->RegisterVariableString('APIStatus', 'API-Status');
        $this->RegisterVariableInteger('LastSuccess', 'Letzter Abruf', '~UnixTimestamp');
        $this->RegisterTimer('Poll', 0, static::PREFIX . '_Refresh($_IPS["TARGET"]);');
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();
        $this->SetTimerInterval('Poll', $this->ReadPropertyInteger('Gateway') > 0
            ? min(86400, max(30, $this->ReadPropertyInteger('Interval'))) * 1000 : 0);
        $this->SetValue('APIStatus', 'Warte auf Aktualisierung');
        $this->SetStatus(IS_INACTIVE);
    }

    protected function refreshData(): string
    {
        return $this->execute(function (): void {
            $data = $this->readData();
            $this->SetValue('Result', json_encode($data, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE));
            $this->SetValue('LastSuccess', time());
        });
    }

    protected function readData(): array
    {
        return $this->query(static::ENDPOINT, $this->selection());
    }

    protected function selection(): string
    {
        return '';
    }

    protected function query(string $operation, string $target = '', int $port = 0, bool $enabled = false): array
    {
        $id = $this->ReadPropertyInteger('Gateway');
        if ($id === 0 || !IPS_InstanceExists($id) ||
            strcasecmp(IPS_GetInstance($id)['ModuleInfo']['ModuleID'], '{1BA8599C-A9FB-4B8F-937C-413733778AA8}') !== 0) {
            throw new RuntimeException('Eine Network-API-Verbindung auswählen.');
        }
        return MCVNET_Query($id, $operation, $target, $port, $enabled);
    }

    protected function execute(callable $task): string
    {
        $lock = 'MCVNetworkInstance.' . $this->InstanceID;
        if (!IPS_SemaphoreEnter($lock, 100)) {
            return 'Ein Vorgang läuft bereits.';
        }
        try {
            $task();
            $message = 'OK';
            $this->SetStatus(IS_ACTIVE);
        } catch (Throwable $error) {
            $message = $error instanceof RuntimeException || $error instanceof InvalidArgumentException
                ? $error->getMessage() : 'Interner Fehler bei der Netzwerkabfrage.';
            $this->SetStatus(201);
        } finally {
            try {
                $this->SetValue('APIStatus', $message ?? 'Interner Fehler');
            } finally {
                IPS_SemaphoreLeave($lock);
            }
        }
        return $message;
    }

    protected function clientData(array $client): array
    {
        if (!$this->ReadPropertyBoolean('NetworkData')) {
            unset($client['ipAddress'], $client['uplinkDeviceId'], $client['access']);
        }
        if (!$this->ReadPropertyBoolean('ConnectionData')) {
            unset($client['type'], $client['connectedAt']);
        }
        return $client;
    }

    protected function clientMatchesType(array $client): bool
    {
        $type = $this->ReadPropertyString('ConnectionType');
        return $type === '' || ($client['type'] ?? '') === $type;
    }

    protected function selectedClients(): array
    {
        $configured = preg_split('/[\s,;]+/', strtolower(trim($this->ReadPropertyString('MacAddresses'))), -1, PREG_SPLIT_NO_EMPTY);
        if (count($configured) > static::MAX_CLIENTS || $configured === []) {
            throw new InvalidArgumentException('Bitte die zulässige Anzahl MAC-Adressen eingeben.');
        }
        $clients = [];
        foreach ($configured as $mac) {
            $mac = str_replace('-', ':', $mac);
            if (!preg_match('/\A[0-9a-f]{2}(?::[0-9a-f]{2}){5}\z/', $mac)) {
                throw new InvalidArgumentException('Ungültige MAC-Adresse.');
            }
            $clients[$mac] = ['macAddress' => $mac, 'connected' => false];
        }
        foreach ($this->query('clients') as $client) {
            $mac = strtolower($client['macAddress'] ?? '');
            if (isset($clients[$mac]) && $this->clientMatchesType($client)) {
                $clients[$mac] = ['connected' => true] + $client;
            }
        }
        return array_values($clients);
    }
}
