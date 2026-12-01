<?php

namespace App\Database;

enum Driver: string
{
    case Mysql = 'mysql';
    case Sqlite = 'sqlite';
}
