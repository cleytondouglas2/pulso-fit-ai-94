<?php
declare(strict_types=1);
namespace ArgusPayments;

/**
 * Sandbox-only Woovi transport. Not connected to live ledger or public routes.
 * Never retry a write with a new correlationID after an ambiguous response.
 */
final class WooviSandbox {
    private const BASE = 'https://api.woovi-sandbox.com/api/v1';
    private \Closure $transport;

    public function __construct(private readonly string $appId, ?\Closure $transport = null) {
        if (trim($appId) === '' || preg_match('/[\x00-\x20\x7f]/', $appId)) {
            throw new \InvalidArgumentException('AppID sandbox inválido');
        }
        $this->transport = $transport ?? self::curl(...);
    }

    private static function id(string $id): string {
        if (!preg_match('/^[A-Za-z0-9_-]{8,128}$/D', $id)) {
            throw new \InvalidArgumentException('correlationID inválido');
        }
        return $id;
    }
    private static function cents(int $value): int {
        if ($value <= 0) throw new \InvalidArgumentException('Valor deve ser positivo em centavos');
        return $value;
    }
    private function request(string $method, string $path, ?array $body = null): array {
        [$status, $raw] = ($this->transport)($method, self::BASE.$path, $this->appId, $body);
        if ($status < 200 || $status >= 300) {
            // Do not leak provider response (could contain PII).
            throw new \RuntimeException('Woovi sandbox HTTP '.(int)$status.'; consulte o mesmo correlationID antes de repetir escrita');
        }
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data)) throw new \RuntimeException('Resposta Woovi inválida');
        return $data;
    }
    private static function curl(string $method, string $url, string $appId, ?array $body): array {
        $ch = curl_init($url);
        $options = [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Authorization: '.$appId,'Accept: application/json','Content-Type: application/json'],
            CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
        ];
        if ($body !== null) $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_THROW_ON_ERROR);
        curl_setopt_array($ch, $options);
        try {
            $raw = curl_exec($ch);
            if (!is_string($raw)) throw new \RuntimeException('Falha de transporte Woovi: resultado desconhecido');
            return [(int)curl_getinfo($ch, CURLINFO_HTTP_CODE), $raw];
        } finally { curl_close($ch); }
    }
    /** Authenticated, read-only test. */
    public function probe(): void { $this->request('GET', '/charge?limit=1'); }
    public function createCharge(string $id, int $value, int $expiresIn = 1800): array {
        if ($expiresIn <= 0) throw new \InvalidArgumentException('Expiração inválida');
        return $this->request('POST', '/charge', [
            'correlationID'=>self::id($id), 'value'=>self::cents($value), 'expiresIn'=>$expiresIn,
        ]);
    }
    public function charge(string $id): array { return $this->request('GET','/charge/'.self::id($id)); }
    /** Only create a sandbox payment. Approval is intentionally a separate call. */
    public function createPayment(string $id, int $value, string $key, string $type, string $lookupId): array {
        if (!in_array($type,['CPF','CNPJ','EMAIL','PHONE','RANDOM'],true)
            || trim($key)==='' || trim($lookupId)==='') throw new \InvalidArgumentException('Chave Pix ou consulta inválida');
        return $this->request('POST','/payment',[
            'correlationID'=>self::id($id),'value'=>self::cents($value),
            'destinationAlias'=>$key,'destinationAliasType'=>$type,'pixKeyEndToEndId'=>$lookupId,
            'autoApprove'=>false,
        ]);
    }
    public function approvePayment(string $id): array {
        return $this->request('POST','/payment/approve',['correlationID'=>self::id($id)]);
    }
    public function payment(string $id): array { return $this->request('GET','/payment/'.self::id($id)); }
    /** Public key must be fetched from the trusted sandbox endpoint, not the request. */
    public static function verifySignature(string $raw, string $signature, string $publicKeyPem): bool {
        $decoded = base64_decode($signature, true);
        if ($decoded === false || $decoded === '') return false;
        $key = openssl_pkey_get_public($publicKeyPem);
        return $key !== false && openssl_verify($raw, $decoded, $key, OPENSSL_ALGO_SHA256) === 1;
    }
}
