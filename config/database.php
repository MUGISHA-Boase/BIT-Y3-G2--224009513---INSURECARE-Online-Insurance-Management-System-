<?php

class Database
{
    private string $host = "localhost";
    private int $port = 3306;
    private string $dbname = "insurance_system";
    private string $username = "root";
    private string $password = "";

    public function connect(): PDO
    {
        try {
            $connection = new PDO(
                "mysql:host={$this->host};port={$this->port};dbname={$this->dbname};charset=utf8mb4",
                $this->username,
                $this->password
            );

            $connection->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            $connection->setAttribute(
                PDO::ATTR_DEFAULT_FETCH_MODE,
                PDO::FETCH_ASSOC
            );

            return $connection;

        } catch (PDOException $e) {
            error_log($e->getMessage());
            throw new RuntimeException(
                "Database connection failed."
            );
        }
    }
}
