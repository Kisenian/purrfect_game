<?php

class SessionHandlerDB implements \SessionHandlerInterface
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    public function open($savePath, $sessionName): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string
    {
        $stmt = $this->conn->prepare("SELECT data FROM sessions WHERE id = ?");
        $stmt->bind_param("s", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row ? $row['data'] : '';
    }

    public function write(string $id, string $data): bool
    {
        $stmt = $this->conn->prepare("INSERT INTO sessions (id, data) VALUES (?, ?)
                                      ON DUPLICATE KEY UPDATE data = VALUES(data), last_accessed = CURRENT_TIMESTAMP");
        $stmt->bind_param("ss", $id, $data);
        return $stmt->execute();
    }

    public function destroy(string $id): bool
    {
        $stmt = $this->conn->prepare("DELETE FROM sessions WHERE id = ?");
        $stmt->bind_param("s", $id);
        return $stmt->execute();
    }

    public function gc(int $max_lifetime): int|false
    {
        $old = time() - $max_lifetime;
        $stmt = $this->conn->prepare("DELETE FROM sessions WHERE last_accessed < FROM_UNIXTIME(?)");
        $stmt->bind_param("i", $old);
        return $stmt->execute() ? 1 : false;
    }
}

$handler = new SessionHandlerDB($conn);
session_set_save_handler($handler, true);

session_start();
