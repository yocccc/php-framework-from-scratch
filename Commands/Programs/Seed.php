<?php

namespace Commands\Programs;

use Commands\AbstractCommand;
use Database\MySQLWrapper;
use Database\Seeder;

class Seed extends AbstractCommand
{
    // コマンド名を設定します
    protected static ?string $alias = 'seed';

    public static function getArguments(): array
    {
        return [];
    }

    public function execute(): int
    {
        $this->runAllSeeds();
        return 0;
    }

    function runAllSeeds(): void
    {
        $directoryPath = dirname(__FILE__, 3) . '/Database/Seeds';

        // ディレクトリをスキャンしてすべてのファイルを取得
        $files = scandir($directoryPath);

        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'php') {

                $className = 'Database\Seeds\\' . pathinfo($file, PATHINFO_FILENAME);

                include_once $directoryPath . '/' . $file;

                if (class_exists($className) && is_subclass_of($className, Seeder::class)) {
                    $seeder = new $className(new MySQLWrapper());
                    $seeder->seed();
                    $this->log("Seed Completed");
                } else throw new \Exception('Seeder must be a class that subclasses the seeder interface');
            }
        }
    }
}
