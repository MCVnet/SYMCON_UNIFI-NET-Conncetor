<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/NetworkApi.php';

class NetworkAPIVerbindung extends IPSModule
{
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyString('Console', '');
        $this->RegisterPropertyString('ApiKey', '');
        $this->RegisterPropertyString('Site', '');
        $this->RegisterPropertyString('TrustedCertificate', '');
        $this->RegisterPropertyString('ConsoleIp', '');
    }

    public function Discover(): string
    {
        try {
            return json_encode($this->api()->list('/sites'), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        } catch (RuntimeException | InvalidArgumentException $error) {
            return $error->getMessage();
        }
    }

    public function Query(string $operation, string $target, int $port, bool $enabled): array
    {
        $api = $this->api();
        if ($operation === 'info') {
            return $api->request('/info');
        }
        $siteId = trim($this->ReadPropertyString('Site'));
        if ($siteId === '') {
            $sites = $api->list('/sites');
            if (count($sites) !== 1 || !is_string($sites[0]['id'] ?? null)) {
                throw new RuntimeException('Bitte in der Network API Verbindung über „Sites anzeigen“ die gewünschte Site-ID ermitteln und speichern.');
            }
            $siteId = $sites[0]['id'];
        }
        try {
            $site = '/sites/' . MCVNetworkApi::id($siteId);
        } catch (InvalidArgumentException $error) {
            throw new InvalidArgumentException('Die Site-ID der Network API Verbindung muss eine UUID sein.', 0, $error);
        }

        return match ($operation) {
            'clients', 'wans', 'devices' => $api->list($site . '/' . $operation),
            'device' => $api->request($site . '/devices/' . MCVNetworkApi::id($target)),
            'statistics' => $api->request($site . '/devices/' . MCVNetworkApi::id($target) . '/statistics/latest'),
            'poe' => $api->request($site . '/devices/' . MCVNetworkApi::id($target) . '/interfaces/ports/' . $port . '/actions', 'POST', ['action' => 'POWER_CYCLE']),
            'acl', 'setAcl' => $this->macRule($api, $site . '/acl-rules/' . MCVNetworkApi::id($target), $operation === 'setAcl' ? $enabled : null),
            default => throw new InvalidArgumentException('Unbekannte Network-Operation.'),
        };
    }

    private function api(): MCVNetworkApi
    {
        return new MCVNetworkApi(
            trim($this->ReadPropertyString('Console')),
            trim($this->ReadPropertyString('ApiKey')),
            trim($this->ReadPropertyString('TrustedCertificate')),
            trim($this->ReadPropertyString('ConsoleIp'))
        );
    }

    private function macRule(MCVNetworkApi $api, string $path, ?bool $enabled): array
    {
        $rule = $api->request($path);
        if (($rule['type'] ?? '') !== 'MAC' || ($rule['action'] ?? '') !== 'BLOCK'
            || ($rule['sourceFilter']['type'] ?? '') !== 'MAC_ADDRESSES'
            || count($rule['sourceFilter']['macAddresses'] ?? []) !== 1
            || ($rule['sourceFilter']['prefixLength'] ?? 48) !== 48
            || !is_bool($rule['enabled'] ?? null)) {
            throw new RuntimeException('Die Regel muss eine MAC-Sperrregel für genau eine Quelladresse sein.');
        }
        if ($enabled === null || $rule['enabled'] === $enabled) {
            return $rule;
        }
        $payload = array_intersect_key($rule, array_flip([
            'type', 'action', 'enabled', 'name', 'description', 'networkIdFilter',
            'sourceFilter', 'destinationFilter', 'enforcingDeviceFilter',
        ]));
        $payload['enabled'] = $enabled;
        $api->request($path, 'PUT', $payload);
        return $api->request($path);
    }
}
