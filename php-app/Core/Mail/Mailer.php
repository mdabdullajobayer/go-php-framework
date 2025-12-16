<?php

namespace Core\Mail;

class Mailer
{
    private string $from;
    private string $smtpHost;
    private int $smtpPort;
    
    public function send(string $to, string $subject, string $body): bool
    {
        $headers = "From: {$this->from}\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        
        return mail($to, $subject, $body, $headers);
    }
}