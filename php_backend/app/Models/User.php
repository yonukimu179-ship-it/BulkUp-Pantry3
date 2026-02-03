<?php
// app/Models/User.php

namespace App\Models;

use PDO;
use PDOException;

class User {
    private $conn; // <-- 이 변수는 private 유지!
    private $table_name = "Users";

    public $user_id;
    public $username;
    public $email;
    public $password_hash;
    public $created_at;
    public $updated_at;

    public function __construct() {
        $database = Database::getInstance();
        $this->conn = $database->getConnection();
    }

    // 새 사용자 생성 (수정됨: 성공 시 lastInsertId() 반환)
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                  SET username=:username, password_hash=:password_hash, email=:email";

        $stmt = $this->conn->prepare($query);

        $this->username = htmlspecialchars(strip_tags($this->username));
        $this->password_hash = htmlspecialchars(strip_tags($this->password_hash));
        $this->email = htmlspecialchars(strip_tags($this->email));

        $stmt->bindParam(":username", $this->username);
        $stmt->bindParam(":password_hash", $this->password_hash);
        $stmt->bindParam(":email", $this->email);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId(); // 성공 시 새로 생성된 ID 반환!
        }
        return false; // 실패 시 false 반환
    }

    // 사용자명으로 사용자 조회
    public function findByUsername() {
        $query = "SELECT user_id, username, password_hash, email, created_at, updated_at
                  FROM " . $this->table_name . "
                  WHERE username = ?
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->username);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->user_id = $row['user_id'];
            $this->username = $row['username'];
            $this->password_hash = $row['password_hash'];
            $this->email = $row['email'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return true;
        }

        return false;
    }

    // 사용자 ID로 사용자 조회 (업데이트 및 삭제를 위해 필요)
    public function findById() {
        $query = "SELECT user_id, username, password_hash, email, created_at, updated_at
                  FROM " . $this->table_name . "
                  WHERE user_id = ?
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->user_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->user_id = $row['user_id'];
            $this->username = $row['username'];
            $this->password_hash = $row['password_hash'];
            $this->email = $row['email'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return true;
        }

        return false;
    }

    // 사용자 정보 업데이트 (이메일 등)
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                  SET email = :email, updated_at = CURRENT_TIMESTAMP
                  WHERE user_id = :user_id";

        $stmt = $this->conn->prepare($query);

        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->user_id = htmlspecialchars(strip_tags($this->user_id));

        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':user_id', $this->user_id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // 사용자 삭제
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE user_id = :user_id";

        $stmt = $this->conn->prepare($query);

        $this->user_id = htmlspecialchars(strip_tags($this->user_id));
        $stmt->bindParam(':user_id', $this->user_id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
}