<?php

declare(strict_types=1);

require_once __DIR__ . '/../Network API/NetworkInstance.php';

class MCVNetworkAcl extends MCVNetworkInstance
{
    protected const PREFIX = 'MCVNACL';
    protected const ENDPOINT = 'acl';
    protected const FIELDS = ['Rule' => ''];

    protected function selection(): string
    {
        return trim($this->ReadPropertyString('Rule'));
    }

    public function SetBlocked(bool $enabled): string
    {
        return $this->execute(function () use ($enabled): void {
            $rule = $this->query('setAcl', $this->selection(), 0, $enabled);
            if (($rule['enabled'] ?? null) !== $enabled) {
                throw new RuntimeException('UniFi hat den gewünschten Sperrstatus noch nicht bestätigt.');
            }
            $this->SetValue('Result', json_encode($rule, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
            $this->SetValue('LastSuccess', time());
        });
    }

    public function Refresh(): string
    {
        return $this->refreshData();
    }
}
