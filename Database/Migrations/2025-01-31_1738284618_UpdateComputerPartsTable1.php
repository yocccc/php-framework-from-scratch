<?php

namespace Database\Migrations;

use Database\SchemaMigration;

class UpdateComputerPartsTable1 implements SchemaMigration
{
    public function up(): array
    {
        return [
            "ALTER TABLE computer_parts ADD COLUMN submitted_by BIGINT",
            //MySQLでは、外部キー制約があるカラムを削除しようとすると、エラーが発生することがある。したがって、通常は外部キー制約を先に削除する必要がある。そのため制約の名前を指定する。自分で指定しなくても自動で割り当てられるが、それを一度クエリで問い合わせなければならないので手間が増える。のであらかじめ指定
            "ALTER TABLE computer_parts ADD CONSTRAINT fk_computer_parts_users FOREIGN KEY (submitted_by) REFERENCES users(id)"
        ];
    }

    public function down(): array
    {
        return [
            // 外部キー制約を削除
            "ALTER TABLE computer_parts DROP FOREIGN KEY fk_computer_parts_users",
            // submitted_byカラムを削除
            "ALTER TABLE computer_parts DROP COLUMN submitted_by"
        ];
    }
}
