<?php

namespace App\Release;

enum NotaryMethod: string
{
    case AppleId = 'apple-id';
    case KeychainProfile = 'keychain-profile';
    case ApiKey = 'api-key';
}
