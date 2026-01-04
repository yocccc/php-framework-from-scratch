<?php

namespace Database;

class DatabaseManager
{
    protected static array $mysqliConnections = [];
    // static変数なので同じ引数なら同じ接続を利用

    public static function getMysqliConnection(string $connectionName = 'default'): MySQLWrapper
    {
        if (!isset(static::$mysqliConnections[$connectionName])) {
            static::$mysqliConnections[$connectionName] = new MySQLWrapper();
        }

        return static::$mysqliConnections[$connectionName];
    }
}
