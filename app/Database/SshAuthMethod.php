<?php

namespace App\Database;

enum SshAuthMethod: string
{
    case Password = 'password';
    case Key = 'key';
}
