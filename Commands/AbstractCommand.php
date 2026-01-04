<?php

namespace Commands;

use Exception;

abstract class AbstractCommand implements Command
{
    protected ?string $value;
    protected array $argsMap = [];
    protected static ?string $alias = null;
    protected static bool $requiredCommandValue = false;

    public function __construct()
    {
        $this->setUpArgsMap();
    }

    private function setUpArgsMap(): void
    {
        $args = $GLOBALS['argv']; //console.phpが受け取ったargvをグローバルスコープから使う

        $startIndex = array_search($this->getAlias(), $args);
        if ($startIndex === false) throw new Exception(sprintf("Could not find alias %s", $this->getAlias()));
        else $startIndex++;

        // php console {command} {command_value} {option1} {option1_value}
        // $$args[$startIndex]は今 {command_value}か{option1(-- or -)}かOutOfBoundsのいずれか。処理分岐

        // $$args[$startIndexが{command_value}じゃない場合
        // OutOfBounds オア　オプションの場合（短縮バージョン完全バージョンどちらも'-'だけでチェック可能）
        if (!isset($args[$startIndex]) || ($args[$startIndex][0] === '-')) {
            // コマンド引数必須なのに渡してない場合、例外発生
            if ($this->isCommandValueRequired()) throw new Exception(sprintf("%s's value is required.", $this->getAlias()));
        }
        // {command_value}の場合
        else {
            $this->argsMap[$this->getAlias()] = $args[$startIndex];
            $startIndex++;
        }

        // オプション引数を格納
        $shellArgs = []; // 値はtrueか文字列
        for ($i = $startIndex; $i < count($args); $i++) {
            $arg = $args[$i];
            if ($arg[0] . $arg[1] === '--') $key = substr($arg, 2);
            else if ($arg[0] === '-') $key = substr($arg, 1);
            else throw new Exception("Options must start with - or --");

            $shellArgs[$key] = true;

            if (isset($args[$i + 1]) && $args[$i + 1] !== '-') {
                $shellArgs[$key] = $args[$i + 1];
                $i++;
            }
        }

        // $argsMapに$shellArgsの中から定義済みのオプションを入れる
        // 結果として、[コマンド=>コマンド引数,オプション=>オプション引数]の全ての引数と値のマップができる
        foreach ($this->getArguments() as $argument) {
            $argString = $argument->getArgument();
            $value = false;

            // $valueをオプションがあるならtrue、引数もあるならその引数にする
            if ($argument->isShortAllowed() && isset($shellArgs[$argString[0]])) $value = $shellArgs[$argString[0]];
            else if (isset($shellArgs[$argString])) $value = $shellArgs[$argString];

            if ($value === false) {
                if ($argument->isRequired()) throw new Exception(sprintf("Could not find the required argument %s", $argString));
                else $this->argsMap[$argString] = false;
            } else {
                $this->argsMap[$argString] = $value;
            }

            $this->log(json_encode($this->argsMap));
        }
    }

    public static function getHelp(): string
    {
        $helpString = "Command: " . static::getAlias() . (static::isCommandValueRequired() ? "{value}" : "") . PHP_EOL;

        $arguments = static::getArguments();
        if (empty($arguments)) return $helpString;

        $helpString .= "Arguments:" . PHP_EOL;

        foreach ($arguments as $argument) {
            $helpString .= "--" . $argument->getArgument();
            if ($argument->isShortAllowed()) {
                $helpString .= "(-" . $argument->getArgument()[0] . ")";
            }
            $helpString .= ": " . $argument->getDescription();
            $helpString .= $argument->isRequired() ? "(Required)" : "(Optional)";
            $helpString .= PHP_EOL;
        }

        return $helpString;
    }

    public function getArgumentValue(string $arg): bool|string
    {
        return $this->argsMap[$arg];
    }

    public static function getAlias(): string
    {
        return static::$alias !== null ? static::$alias : static::class;
    }

    public static function isCommandValueRequired(): bool
    {
        return static::$requiredCommandValue;
    }

    public function getCommandValue(): string
    {
        return $this->argsMap[static::getAlias()] ?? "";
        //nul演算子はkeyがない時も使える
    }

    protected function log(string $info): void
    {
        fwrite(STDOUT, $info . PHP_EOL);
    }

    public abstract static function getArguments(): array;
    public abstract function execute(): int;
}
