<?php

namespace App\Dto;

class ConnectionConfig
{
    public function __construct(
        public string $host = '127.0.0.1',
        public int $port = 3306,
        public string $user = 'root',
        public ?string $password = null,
        public string $dbname = '',
        public string $driver = 'pdo_mysql',
    ) {
    }

    public function toDsn(): string
    {
        return sprintf(
            '%s:host=%s;port=%d;dbname=%s',
            $this->getShortDriver(),
            $this->host,
            $this->port,
            $this->dbname
        );
    }

    private function getShortDriver(): string
    {
        if (str_starts_with($this->driver, 'pdo_')) {
            return substr($this->driver, 4);
        }
        return $this->driver;
    }
}
