<?php

class SQLHelper {

    private $sql;

    private $hostname = "localhost";
    private $username = "root";
    private $password = "";

    private $database_name = "amirbaha_urlshort_db";
    private $result = "";

    public function __construct() {
        $this->sql = new mysqli($this->getHostname(), $this->getUsername(), $this->getPassword(), $this->getDatabaseName());
        if ($this->getSql()->connect_error) {
            die("Connection failed: " . $this->getSql()->connect_error);
        }
    }

    public function queryPrepared(string $sql, string $types, array $params) {
        try {
            $stmt = $this->getSql()->prepare($sql);
            if ($stmt === false) {
                return false;
            }
            if ($params !== [] && !$stmt->bind_param($types, ...$params)) {
                $stmt->close();
                return false;
            }
            if (!$stmt->execute()) {
                $stmt->close();
                return false;
            }
            $result = $stmt->get_result();
            if ($result === false) {
                $stmt->close();
                return true;
            }
            return $result;
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }

    public function setResult($result) {
        $this->result = $result;
    }

    public function getResult() {
        return $this->result;
    }

    public function getDatabaseName() {
        return $this->database_name;
    }

    public function getHostname() {
        return $this->hostname;
    }

    public function getPassword() {
        return $this->password;
    }

    public function getSql() {
        return $this->sql;
    }

    public function getUsername() {
        return $this->username;
    }

}