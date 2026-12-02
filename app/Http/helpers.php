<?php

if (! function_exists('humanFilesize')) {
    function humanFilesize($size, $precision = 2)
    {
        $units = ['B','kB','MB','GB','TB','PB','EB','ZB','YB'];
        $step = 1024;
        $i = 0;

        while (($size / $step) > 0.9) {
            $size = $size / $step;
            $i++;
        }
        
        return round($size, $precision).$units[$i];
    }
}

function get_stock($product_id,$variation_id){

    $total=0;
    $data=\App\Models\VariationLocationDetails::where(['product_id'=>$product_id,'variation_id'=>$variation_id])->sum('qty_available');
    return $total +=$data;
}



function sendSMSFromHelper($number, $message){

        $data =[
                'user' => '',
                'password' => '',
                'senderid' => '',
                'channel' => 'Normal',
                'DCS' => '0',
                'flashsms' => '0',
                'number' => $number,
                'text' =>$message,
        ];
        $query = http_build_query($data);
        $url = "http://sms.ajuratech.com/api/mt/SendSMS?$query";
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_URL, $url);
        $done =  curl_exec($ch);
        curl_close($ch);

}


function getSmsBalance(){

        $data =[
                'User' => '',
                'Password' => '',
        ];
        $query = http_build_query($data);
        $url = "http://sms.ajuratech.com/api/mt/GetBalance?$query";
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_URL, $url);
        $done =  curl_exec($ch);
        curl_close($ch);
        return $done;

}