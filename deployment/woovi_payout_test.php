<?php
declare(strict_types=1);
require_once __DIR__.'/WooviPayout.php';
use ArgusPayments\WooviPayout;
function verify(bool $condition):void { if(!$condition) throw new RuntimeException('Pix Out fixture failed'); }
$calls=[];
$api=new WooviPayout('synthetic-id',function($m,$u,$id,$b)use(&$calls){$calls[]=[$m,$u,$b];return [200,'{}'];});
$api->probe();$api->lookup('+5511999999999','PHONE');$api->create('argus-123456',1500,'+5511999999999','PHONE','mock-lookup');$api->approve('argus-123456');$api->get('argus-123456');
verify(count($calls)===5&&$calls[2][2]['autoApprove']===false&&$calls[2][2]['value']===1500&&$calls[3][2]['correlationID']==='argus-123456');
try{$api->lookup('11999999999','PHONE');throw new LogicException('Invalid key accepted');}catch(InvalidArgumentException){}
try{(new WooviPayout('synthetic-id'))->approve('argus-123456');throw new RuntimeException('Write not blocked');}catch(LogicException){}
$r=['payment'=>['sourceAccountId'=>'account','correlationID'=>'argus-123456','status'=>'CONFIRMED','value'=>1500],'transaction'=>['value'=>1500,'endToEndId'=>'mock-e2e']];
verify(WooviPayout::confirmed($r,'argus-123456',1500,'account'));
verify(!WooviPayout::confirmed($r,'argus-123456',1501,'account'));
verify(!WooviPayout::confirmed($r,'argus-123456',1500,'another-account'));
$r['payment']['status']='PROCESSING';verify(!WooviPayout::confirmed($r,'argus-123456',1500,'account'));
echo "PASS: Woovi payout contracts, key validation, confirmation and production write gate\n";
