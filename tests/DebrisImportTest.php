<?php

use PHPUnit\Framework\TestCase;

define('IN_SPYOGAME', true);
$table_prefix = 'test_';
require_once __DIR__ . '/../_xtense.php';

final class DebrisImportTest extends TestCase
{
    public function testImportClearsAllPositionsAndStoresOnlyDebrisAboveThreshold(): void
    {
        global $db;
        $db = new class {
            public array $queries = [];

            public function sql_query(string $query): void
            {
                $this->queries[] = $query;
            }
        };

        self::assertTrue(cdr([
            'galaxy' => 2,
            'system' => 42,
            'data' => [
                1 => ['debris' => ['metal' => 5000]],
                2 => ['debris' => ['metal' => 5001, 'cristal' => 2]],
            ],
        ]));

        $deletes = array_filter($db->queries, fn(string $query) => str_starts_with($query, 'DELETE'));
        $inserts = array_filter($db->queries, fn(string $query) => str_starts_with($query, 'INSERT'));
        self::assertCount(15, $deletes);
        self::assertCount(1, $inserts);
        self::assertStringContainsString("'5003', '5001', '2'", reset($inserts));
        self::assertStringContainsString("`coord`=':42:15'", end($deletes));
    }
}
