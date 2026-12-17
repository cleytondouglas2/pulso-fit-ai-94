<?php
declare(strict_types=1);
// Production preflight only. No financial mutations or response data logging.
$id = (string)getenv('WOOVI_APP_ID');
if ($id === '' || preg_match('/[\x00-\x20\x7f]/', $id)) {
    fwrite(STDERR, "Woovi preflight: AppID absent or invalid format\n");
    exit(0);
}
$ch = curl_init('https://api.woovi.com/api/v1/charge?limit=1');
curl_setopt_array($ch, [
    CURLOPT_HTTPGET => true,
    CURLOPT_HTTPHEADER => ['Authorization: '.$id, 'Accept: application/json'],
    CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15,
    CURLOPT_FOLLOWLOCATION => false, CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
    CURLOPT_WRITEFUNCTION => static fn($ch, $chunk) => strlen($chunk),
]);
$result = curl_exec($ch);
$status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
if ($result === false) {
    fwrite(STDERR, "Woovi preflight: transport failure\n");
} elseif ($status === 200) {
    fwrite(STDERR, "Woovi preflight: production charge read authenticated (HTTP 200)\n");
} else {
    fwrite(STDERR, "Woovi preflight: HTTP ".$status." (not verified)\n");
}

 // Read-only scope probe; never create a payment to test permissions.
 $ch = curl_init('https://api.woovi.com/api/v1/payment?limit=1');
 curl_setopt_array($ch, [
    CURLOPT_HTTPGET=>true, CURLOPT_HTTPHEADER=>['Authorization: '.$id,'Accept: application/json'],
    CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false,
    CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
    CURLOPT_WRITEFUNCTION=>static fn($ch,$chunk)=>strlen($chunk),
 ]);
 $result=curl_exec($ch); $status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
 fwrite(STDERR, $result===false ? "Woovi Pix Out preflight: transport failure\n" :
    "Woovi Pix Out preflight: payment list HTTP ".$status." (read scope only)\n");
