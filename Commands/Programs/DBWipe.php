<?php

namespace Commands\Programs;

use Commands\AbstractCommand;
use Commands\Argument;
use Database\MySQLWrapper;
use Helpers\Settings;
use Exception;


class DBWipe extends AbstractCommand
{
    protected static ?string $alias = 'dbwipe';

    public static function getArguments(): array
    {
        return [(new Argument('backup'))->description('Take backup before delete all the databases.')->required(false)->allowAsShort(true)];
    }

    public function execute(): int
    {
        $backup = $this->getArgumentValue("backup");
        if ($backup === true) {
            $this->backup();
        }

        $mysqli = new MySQLWrapper();
        $dbname = Settings::env("DATABASE_NAME");
        $tables = $mysqli->query("SHOW TABLES FROM `$dbname`");
        $mysqli->query("SET FOREIGN_KEY_CHECKS = 0");
        while ($row = $tables->fetch_row()) {
            $table = $row[0];
            $mysqli->query("DROP TABLE `$table`");
        }
        $mysqli->query("SET FOREIGN_KEY_CHECKS = 1");

        $this->log("Database Deleted.");

        return 0;
    }

    private function backup(): void
    {
        $host = "localhost";
        $user = Settings::env("DATABASE_USER");
        $password = Settings::env("DATABASE_USER_PASSWORD");
        $dbname = Settings::env("DATABASE_NAME");

        $path = dirname(__FILE__, 3) . "/Database/Backups/";
        if (!is_dir($path)) mkdir($path);
        $backupFile = $path . date("Y-m-d") . time() .  "_{$dbname}_backup.sql";
        $command = "mysqldump --host=$host --user=$user --password=$password $dbname > $backupFile";


        exec($command, $output, $result);

        if ($result === 0) {
            $this->log("Backup completed");
        } else {
            throw new Exception('Backup failed');
        }
    }
}
