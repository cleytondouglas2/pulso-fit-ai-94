<?php
declare(strict_types=1);
namespace ArgusPayments;

/** Pix Out transport. Not an authorization or ledger layer.
 * Production writes remain disabled until wallet reservation, 2FA and reconciliation are integrated.
 */
final class WooviPayout {
    private const BASE='https://api.woovi.com/api/v1';
    private \Closure $transport;
    public function __construct(private readonly string $appId, ?\Closure $transport=null) {
        if ($appId==='' || preg_match('/[\x00-\x20\x7f]/',$appId)) throw new \InvalidArgumentException('AppID inválido');
        $this->transport=$transport ?? self::http(...);
    }
    private static function http(string $method,string $url,string $appId,?array $body):array {
        if($method!=='GET') throw new \LogicException('Pix Out real bloqueado até integração financeira homologada');
        $ch=curl_init($url);
        curl_setopt_array($ch,[CURLOPT_HTTPGET=>true,CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_HTTPHEADER=>['Authorization: '.$appId,'Accept: application/json'],
            CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
        try { $raw=curl_exec($ch); return [(int)curl_getinfo($ch,CURLINFO_HTTP_CODE),$raw]; }
        finally { curl_close($ch); }
    }
    private function request(string $method,string $path,?array $body=null):array {
        [$status,$raw]=($this->transport)($method,self::BASE.$path,$this->appId,$body);
        if(!is_string($raw)||$status<200||$status>=300) throw new \RuntimeException('Woovi Pix Out HTTP '.(int)$status.'; consultar correlationID original antes de repetir');
        $response=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
        if(!is_array($response)) throw new \RuntimeException('Resposta Woovi inválida');
        return $response;
    }
    private static function id(string $id):string {
        if(!preg_match('/^[a-zA-Z0-9_-]{8,128}$/D',$id)) throw new \InvalidArgumentException('correlationID inválido');
        return $id;
    }
    public static function validateKey(string $key,string $type):void {
        $valid=match($type) {
            'CPF'=>preg_match('/^\d{11}$/D',$key)===1,
            'CNPJ'=>preg_match('/^\d{14}$/D',$key)===1,
            'PHONE'=>preg_match('/^\+55\d{10,11}$/D',$key)===1,
            'EMAIL'=>filter_var($key,FILTER_VALIDATE_EMAIL)!==false,
            'RANDOM'=>preg_match('/^[a-f0-9]{8}-(?:[a-f0-9]{4}-){3}[a-f0-9]{12}$/iD',$key)===1,
            default=>false
        };
        if(!$valid)throw new \InvalidArgumentException('Chave Pix incompatível com o tipo');
    }
    public function probe():void {$this->request('GET','/payment?limit=1');}
    public function lookup(string $key,string $type):array {
        self::validateKey($key,$type);
        return $this->request('POST','/pix-keys/check',['pixKey'=>$key]);
    }
    public function create(string $id,int $cents,string $key,string $type,string $lookupId):array {
        self::validateKey($key,$type);
        if($cents<=0||trim($lookupId)==='')throw new \InvalidArgumentException('Valor ou consulta de chave inválidos');
        return $this->request('POST','/payment',['correlationID'=>self::id($id),'value'=>$cents,
            'destinationAlias'=>$key,'destinationAliasType'=>$type,'pixKeyEndToEndId'=>$lookupId,'autoApprove'=>false]);
    }
    public function approve(string $id):array {
        return $this->request('POST','/payment/approve',['correlationID'=>self::id($id)]);
    }
    public function get(string $id):array {return $this->request('GET','/payment/'.self::id($id));}
    public static function confirmed(array $response,string $id,int $cents,string $sourceAccountId):bool {
        $p=$response['payment']??[];$t=$response['transaction']??[];
        return $sourceAccountId!==''&&($p['sourceAccountId']??null)===$sourceAccountId
            &&($p['correlationID']??null)===$id&&($p['status']??null)==='CONFIRMED'
            &&($p['value']??null)===$cents&&($t['value']??null)===$cents
            &&is_string($t['endToEndId']??null)&&$t['endToEndId']!=='';
    }
}
