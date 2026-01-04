<?php
//クラス名を文字列で返している
// return "Commands\Programs\Migrate"と文字列で返しても同じ
// ::classを使うことでクラスであることを明示、namespaceがあれば補完。vIDEのリファクタリング機能、タイプミスに気付けると言った利点がある
return [
    Commands\Programs\Migrate::class,
    Commands\Programs\CodeGeneration::class,
    Commands\Programs\DBWipe::class,
    Commands\Programs\Seed::class
];
