<?php 
    class Curl {
        public final static function execute($url, $username, $password, $method, $data)  {
            //apikey can be nulled 
            $curl = curl_init();
            curl_setopt($curl, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json'
            ));
            switch ($method)    {
                case "POST": 
                    curl_setopt($curl, CURLOPT_POST, true);
                    if ($data)
                        curl_setopt($curl, CURLOPT_POSTFIELDS, $data); 
                    //curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
                    break;
                case "PUT":
                    curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "PUT");
                    if ($data)
                        curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
                    break;
               case "PATCH":
                    curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "PATCH");
                    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
                    if ($data) 
                        curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
                    break;
               case "DELETE":
                    curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "DELETE"); 
                    //curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
                    if ($data)
                        curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
                    break;
                default:
                    if ($data)  
                        $url = sprintf("%s?%s", $url, http_build_query($data));
            }
            //OPTIONS
            curl_setopt($curl, CURLOPT_URL, $url);
            curl_setopt($curl, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
            curl_setopt($curl, CURLOPT_USERPWD, "$username:$password");
            ob_start(); //ob is Output Buffer
            curl_exec($curl);
            $result = ob_get_contents();
            curl_close($curl);
            ob_end_clean();
            return $result;
        }
    }
?>