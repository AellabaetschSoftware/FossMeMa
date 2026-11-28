<?php

namespace App\Update;

class PhpExitHandler implements ExitHandler
{
    public function redirectAndExit(string $url): void
    {
        http_response_code(302);
        header('Location: '.$url);

        exit;
    }
}
