<?php
namespace MotoParts\App\Models;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

final class UserAuth
{
    private \mysqli $conn;

    public function __construct(\mysqli $conn) { $this->conn = $conn; }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->conn->prepare('SELECT id, fullname, email, phone, role, password FROM nguoi_dung WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->conn->prepare('SELECT id, fullname, email, phone, role FROM nguoi_dung WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->conn->prepare('SELECT id FROM nguoi_dung WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() !== null;
    }

    // Phase 44.3: registration asks no phone; nguoi_dung.phone stays NULL until the customer adds it in the profile.
    public function createCustomer(string $name, string $email, string $hash): int
    {
        $stmt = $this->conn->prepare("INSERT INTO nguoi_dung (fullname, email, phone, password, role) VALUES (?, ?, NULL, ?, 'customer')");
        $stmt->bind_param('sss', $name, $email, $hash);
        $stmt->execute();
        return (int) $this->conn->insert_id;
    }
}
