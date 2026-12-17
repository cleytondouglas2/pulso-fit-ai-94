<?php
declare(strict_types=1);
require_once __DIR__.'/WooviSandbox.php';
use ArgusPayments\WooviSandbox;
function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
$calls = [];
$transport = function ($method,$url,$appId,$body) use (&$calls) {
    $calls[] = [$method,$url,$appId,$body];
    return [200, '{"charge":{"status":"ACTIVE"}}'];
};
$api = new WooviSandbox('synthetic-app-id',$transport);
$id = 'argus-test-123456';
$api->probe();
$api->createCharge($id, 1234);
$api->charge($id);
$api->createPayment($id,1234,'synthetic@example.invalid','EMAIL','synthetic-lookup');
$api->approvePayment($id);
$api->payment($id);
check(count($calls)===6,'Unexpected calls');
foreach($calls as $call) check(str_starts_with($call[1],'https://api.woovi-sandbox.com/api/v1/'),'Sandbox only');
check($calls[1][3]===['correlationID'=>$id,'value'=>1234,'expiresIn'=>1800],'Charge contract');
check($calls[3][3]['autoApprove']===false,'No auto approval');
check($calls[4][3]===['correlationID'=>$id],'Approval contract');
try { $api->createCharge($id,0); throw new RuntimeException('Invalid amount accepted'); } catch (InvalidArgumentException) {}
try { $api->charge('../invalid'); throw new RuntimeException('Invalid ID accepted'); } catch (InvalidArgumentException) {}
check(count($calls)===6,'Invalid inputs reached API');
$fail = new WooviSandbox('synthetic-app-id',fn()=>[503,'{"sensitive":"not for logs"}']);
try { $fail->probe(); throw new LogicException('HTTP error accepted'); } catch (RuntimeException $e) { check(!str_contains($e->getMessage(),'sensitive'),'Sensitive body leaked'); }
$key = openssl_pkey_new(['private_key_bits'=>2048,'private_key_type'=>OPENSSL_KEYTYPE_RSA]);
check($key!==false,'RSA setup');
$public = openssl_pkey_get_details($key)['key'];
$raw = '{"event":"OPENPIX:CHARGE_COMPLETED"}';
check(openssl_sign($raw,$signature,$key,OPENSSL_ALGO_SHA256),'Sign fixture');
check(WooviSandbox::verifySignature($raw,base64_encode($signature),$public),'Valid signature rejected');
check(!WooviSandbox::verifySignature($raw.' ',base64_encode($signature),$public),'Altered body accepted');
check(!WooviSandbox::verifySignature($raw,'!', $public),'Invalid base64 accepted');
echo "PASS: Woovi sandbox transport, request contracts, input validation and RSA signature fixtures\n";
