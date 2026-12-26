<?php

$url = 'https://awshomo.afip.gov.ar/sr-padron/webservices/personaServiceA5?WSDL';

$curl = curl_init($url);

curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_HTTPGET => true,
    CURLOPT_VERBOSE => true,
]);

$respuesta = curl_exec($curl);

echo "\nERROR: ".curl_error($curl);
echo "\nHTTP: ".curl_getinfo($curl, CURLINFO_HTTP_CODE);
echo "\nIP: ".curl_getinfo($curl, CURLINFO_PRIMARY_IP);
echo "\nRESPUESTA:\n".substr((string) $respuesta, 0, 1000);

curl_close($curl);
