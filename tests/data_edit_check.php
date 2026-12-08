<?php
// Settings -> Data: what a saved row writes. No database: only the pure parts. Run: php tests/data_edit_check.php
require __DIR__ . '/../app/Services/DataBrowser.php';

function same(mixed $got, mixed $want, string $what): void
{
    if ($got !== $want) {
        fwrite(STDERR, "FAIL $what: " . var_export($got, true) . "\n");
        exit(1);
    }
}

same(DataBrowser::editable('pool'), ['kg', 'updated_at'], 'key columns are never changed');
same(DataBrowser::editable('machines'), ['line_id', 'sort_order', 'is_active'], 'the machine code is fixed');
same(DataBrowser::editable('users'), ['full_name', 'role', 'is_active'], 'no login column');
same(DataBrowser::rowId(['resin_id' => 117, 'form' => 'V'], DataBrowser::keys('pool')), '117|V', 'two-column key');

$cols = ['kg', 'note', 'role'];
$choices = ['role' => ['mh' => 'mh', 'admin' => 'admin']];
same(DataBrowser::changes($cols, ['kg' => '5', 'note' => "a\r\nb"], ['kg' => '5', 'note' => "a\nb"], $choices, []), [[], null], 'untouched = nothing');
same(DataBrowser::changes($cols, ['kg' => '', 'id' => '9'], ['kg' => '5', 'id' => '1'], $choices, ['kg']), [['kg' => [null, '5']], null], 'emptied = null, unlisted column ignored');
same(DataBrowser::changes($cols, ['role' => 'boss'], ['role' => 'mh'], $choices, [])[1], 'Pick role from the list.', 'value outside the list');

[$sql, $params, $where, $whereParams] = DataBrowser::updateSql('`t`', ['kg' => ['7', '5'], 'note' => ['x', '']], ['id' => '3']);
same($sql, "UPDATE `t` SET `kg` = ?, `note` = ? WHERE `id` = ? AND `kg` <=> ? AND IFNULL(`note`, '') = ''", 'old values guard the update');
same($params, ['7', 'x', '3', '5'], 'values in order');
same($whereParams, ['3', '5'], 'where values');
echo "OK\n";
