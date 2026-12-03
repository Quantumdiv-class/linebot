<?php
// LineClient.php
use GuzzleHttp\Client;

class LineClient
{
    private $accessToken;
    private $secret;
    private $http;

    public function __construct($accessToken, $secret)
    {
        $this->accessToken = $accessToken;
        $this->secret = $secret;
        $this->http = new \GuzzleHttp\Client([
            'base_uri' => 'https://api.line.me/v2/bot/',
        ]);
    }

    public function reply($data)
    {
        $this->http->post('message/reply', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type'  => 'application/json',
            ],
            'json' => $data,
        ]);
    }

    public function push($messages)
    {
        foreach ($messages as $msg) {
            $this->http->post('message/push', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->accessToken,
                    'Content-Type'  => 'application/json',
                ],
                'json' => $msg,
            ]);
        }
    }
}
