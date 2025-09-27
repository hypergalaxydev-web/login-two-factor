<?php
use \Firebase\JWT\JWT;
use \Firebase\JWT\Key;

class TwoFactorService
{
    
    public static function getLink()
    {
        $ini  = AdiantiApplicationConfig::get();
        
        $login = TSession::getValue('login');
        
        $key = APPLICATION_NAME . $ini['general']['seed'];
        
        $token = [
            "user" => $login,
            "expires" => strtotime("+ 5 minutes")
        ];
        
        $jwt = base64_encode(JWT::encode($token, $key, 'HS256'));
        
        $referer = $_SERVER['HTTP_REFERER'];
        $url = substr($referer, 0, strpos($referer, 'index.php'));
        $url .= 'index.php?class=TwoFactorController&method=validate&jwt='.$jwt;
        
        return $url;
    }
    
    public static function validate()
    {
        $ini  = AdiantiApplicationConfig::get();
        
        $key = APPLICATION_NAME . $ini['general']['seed'];
            
        $token = (array) JWT::decode(base64_decode($_REQUEST['jwt']), new Key($key, 'HS256'));
        
        $login = $token['user'];
        $expires = $token['expires'];
        
        if ($expires < strtotime('now'))
        {
            throw new Exception('Token expired. This operation is not allowed');
        }
        
        return $login;
    }
}
