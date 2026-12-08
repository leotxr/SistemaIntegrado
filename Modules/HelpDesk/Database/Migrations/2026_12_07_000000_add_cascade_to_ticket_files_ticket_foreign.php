<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $foreignKey = $this->getTicketForeignKey();

        if (!$foreignKey) {
            $this->addTicketForeignKey('CASCADE', 'CASCADE');
            return;
        }

        if (
            $foreignKey->delete_rule === 'CASCADE'
            && $foreignKey->update_rule === 'CASCADE'
        ) {
            return;
        }

        $this->dropTicketForeignKey($foreignKey->constraint_name);
        $this->addTicketForeignKey('CASCADE', 'CASCADE');
    }

    public function down()
    {
        $foreignKey = $this->getTicketForeignKey();

        if (!$foreignKey) {
            return;
        }

        $this->dropTicketForeignKey($foreignKey->constraint_name);
        $this->addTicketForeignKey('NO ACTION', 'NO ACTION');
    }

    private function getTicketForeignKey()
    {
        return DB::table('information_schema.REFERENTIAL_CONSTRAINTS as rc')
            ->join(
                'information_schema.KEY_COLUMN_USAGE as kcu',
                function ($join) {
                    $join->on(
                        'kcu.CONSTRAINT_SCHEMA',
                        '=',
                        'rc.CONSTRAINT_SCHEMA'
                    )->on(
                        'kcu.CONSTRAINT_NAME',
                        '=',
                        'rc.CONSTRAINT_NAME'
                    );
                }
            )
            ->where(
                'rc.CONSTRAINT_SCHEMA',
                DB::connection()->getDatabaseName()
            )
            ->where('rc.TABLE_NAME', 'ticket_files')
            ->where('kcu.TABLE_NAME', 'ticket_files')
            ->where('kcu.COLUMN_NAME', 'ticket_id')
            ->where('kcu.REFERENCED_TABLE_NAME', 'tickets')
            ->select([
                'rc.CONSTRAINT_NAME as constraint_name',
                'rc.DELETE_RULE as delete_rule',
                'rc.UPDATE_RULE as update_rule',
            ])
            ->first();
    }

    private function dropTicketForeignKey(string $constraintName): void
    {
        DB::statement(sprintf(
            'ALTER TABLE `ticket_files` DROP FOREIGN KEY %s',
            $this->quoteIdentifier($constraintName)
        ));
    }

    private function addTicketForeignKey(
        string $onUpdate,
        string $onDelete
    ): void {
        DB::statement(sprintf(
            'ALTER TABLE `ticket_files`
                ADD CONSTRAINT `ticket_files_ticket_id_foreign`
                FOREIGN KEY (`ticket_id`)
                REFERENCES `tickets` (`id`)
                ON UPDATE %s
                ON DELETE %s',
            $onUpdate,
            $onDelete
        ));
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }
};
