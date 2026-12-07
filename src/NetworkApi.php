<?php

declare(strict_types=1);

final class MCVNetworkApi
{
    private string $baseUrl;

    public function __construct(string $console, private string $apiKey)
    {
        $parts = parse_url($console);
        if (!filter_var($console, FILTER_VALIDATE_URL) || !is_array($parts)
            || ($parts['scheme'] ?? '') !== 'https'
            || array_diff(array_keys($parts), ['scheme', 'host', 'port', 'path'])
            || !in_array($parts['path'] ?? '', ['', '/'], true)) {
            throw new InvalidArgumentException('Konsolenadresse als HTTPS-URL ohne Pfad eingeben.');
        }
        if ($apiKey === '' || preg_match('/[\x00-\x20\x7f]/', $apiKey)) {
            throw new InvalidArgumentException('Gültigen API-Schlüssel eingeben.');
        }
        $this->baseUrl = rtrim($console, '/') . '/proxy/network/integration/v1';
    }

    public static function id(string $value): string
    {
        if (!preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/i', $value)) {
            throw new InvalidArgumentException('Gültige UniFi-ID eingeben.');
        }
        return $value;
    }

    public function request(string $path, string $method = 'GET', ?array $payload = null): array
    {
        $curl = curl_init($this->baseUrl . $path);
        $options = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json', 'X-API-Key: ' . $this->apiKey],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];
        if ($payload !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_THROW_ON_ERROR);
        }
        curl_setopt_array($curl, $options);
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_errno($curl);
        if ($body === false) {
            throw new RuntimeException('Verbindung zur UniFi-Konsole fehlgeschlagen (cURL ' . $error . ').');
        }
        if ($status < 200 || $status >= 300) {
            throw new RuntimeException('UniFi Network meldet HTTP ' . $status . '.');
        }
        if (trim($body) === '') {
            return [];
        }
        try {
            $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new RuntimeException('UniFi Network hat kein gültiges JSON geliefert.');
        }
        if (!is_array($data)) {
            throw new RuntimeException('Unerwartete Antwort von UniFi Network.');
        }
        return $data;
    }

    public function list(string $path): array
    {
        $results = [];
        for ($offset = 0; ; $offset += count($page['data'])) {
            $page = $this->request($path . '?' . http_build_query(['offset' => $offset, 'limit' => 100]));
            if (($page['offset'] ?? null) !== $offset || !is_int($page['totalCount'] ?? null)
                || !is_array($page['data'] ?? null) || !array_is_list($page['data'])) {
                throw new RuntimeException('Ungültige Seitenstruktur der UniFi-Antwort.');
            }
            $results = array_merge($results, $page['data']);
            if (count($results) >= $page['totalCount']) {
                return $results;
            }
            if ($page['data'] === [] || count($results) >= 10000) {
                throw new RuntimeException('Die UniFi-Liste konnte nicht vollständig geladen werden.');
            }
        }
    }
}
