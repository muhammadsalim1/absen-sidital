<?php

define("WA_TOKEN","t16i1Qnkef7PZXBXqFb2");

function sendWhatsApp($target,$message){

$target = preg_replace('/[^0-9]/','',$target);

if(substr($target,0,1)=="0"){
$target="62".substr($target,1);
}

$curl = curl_init();

curl_setopt_array($curl,[
CURLOPT_URL=>"https://api.fonnte.com/send",
CURLOPT_RETURNTRANSFER=>true,
CURLOPT_POST=>true,
CURLOPT_POSTFIELDS=>[
'target'=>$target,
'message'=>$message
],
CURLOPT_HTTPHEADER=>[
"Authorization: ".WA_TOKEN
]
]);

$response = curl_exec($curl);
$httpcode = curl_getinfo($curl,CURLINFO_HTTP_CODE);
$error = curl_error($curl);

curl_close($curl);

return[
'success'=>($httpcode==200),
'response'=>$response,
'httpcode'=>$httpcode,
'error'=>$error
];

}
?>