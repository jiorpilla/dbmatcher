<?php

namespace App\Service;

use App\Dto\ConnectionConfig;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\AbstractSchemaManager;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;

class SchemaService
{
    public function getConnection(ConnectionConfig $config): Connection
    {
        $params = [
            'dbname' => $config->dbname,
            'user' => $config->user,
            'password' => $config->password,
            'host' => $config->host,
            'port' => $config->port,
            'driver' => $config->driver,
        ];

        return DriverManager::getConnection($params);
    }

    /**
     * @return string[]
     */
    public function getTables(ConnectionConfig $config): array
    {
        $conn = $this->getConnection($config);
        try {
            return $conn->createSchemaManager()->listTableNames();
        } finally {
            $conn->close();
        }
    }

    public function syncTableSchema(ConnectionConfig $mainConfig, ConnectionConfig $targetConfig, string $tableName): void
    {
        $mainConn = $this->getConnection($mainConfig);
        $targetConn = $this->getConnection($targetConfig);

        try {
            $mainSm = $mainConn->createSchemaManager();
            $targetSm = $targetConn->createSchemaManager();

            $mainTable = $mainSm->introspectTable($tableName);

            if ($targetSm->tablesExist([$tableName])) {
                $targetTable = $targetSm->introspectTable($tableName);
                $diff = $targetSm->createComparator()->compareTables($targetTable, $mainTable);

                $queries = $targetSm->getDatabasePlatform()->getAlterTableSQL($diff);
                foreach ($queries as $sql) {
                    $targetConn->executeStatement($sql);
                }
            } else {
                $queries = $targetSm->getDatabasePlatform()->getCreateTableSQL($mainTable);
                foreach ($queries as $sql) {
                    $targetConn->executeStatement($sql);
                }
            }
        } finally {
            $mainConn->close();
            $targetConn->close();
        }
    }

    public function compareTableSchema(ConnectionConfig $mainConfig, ConnectionConfig $targetConfig, string $tableName): bool
    {
        $mainConn = $this->getConnection($mainConfig);
        $targetConn = $this->getConnection($targetConfig);

        try {
            $mainSm = $mainConn->createSchemaManager();
            $targetSm = $targetConn->createSchemaManager();

            if (!$targetSm->tablesExist([$tableName])) {
                return false;
            }

            $mainTable = $mainSm->introspectTable($tableName);
            $targetTable = $targetSm->introspectTable($tableName);

            $diff = $mainSm->createComparator()->compareTables($mainTable, $targetTable);

            return $diff->isEmpty();
        } catch (\Exception $e) {
            return false;
        } finally {
            $mainConn->close();
            $targetConn->close();
        }
    }
}
