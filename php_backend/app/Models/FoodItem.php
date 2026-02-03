<?php
// app/Models/FoodItem.php

namespace App\Models;

use PDO;
use PDOException;

class FoodItem {
    private $conn;
    private $table_name = "FoodItems";

    public $food_id;
    public $name;
    public $calories;
    public $protein_g;
    public $carbs_g;
    public $fat_g;
    public $serving_size_g;
    public $created_at;
    public $updated_at;

    public function __construct() {
        $database = Database::getInstance();
        $this->conn = $database->getConnection();
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                  SET name=:name, calories=:calories, protein_g=:protein_g, carbs_g=:carbs_g, fat_g=:fat_g, serving_size_g=:serving_size_g";

        $stmt = $this->conn->prepare($query);

        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->calories = htmlspecialchars(strip_tags($this->calories));
        $this->protein_g = htmlspecialchars(strip_tags($this->protein_g));
        $this->carbs_g = htmlspecialchars(strip_tags($this->carbs_g));
        $this->fat_g = htmlspecialchars(strip_tags($this->fat_g)); // 이 라인 수정 없음 - 기존 값 사용
        $this->serving_size_g = htmlspecialchars(strip_tags($this->serving_size_g));

        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":calories", $this->calories, PDO::PARAM_INT);
        $stmt->bindParam(":protein_g", $this->protein_g);
        $stmt->bindParam(":carbs_g", $this->carbs_g);
        $stmt->bindParam(":fat_g", $this->fat_g); // <------------------ 🚨 여기가 수정된 부분입니다! 따옴표와 중괄호 제거!
        $stmt->bindParam(":serving_size_g", $this->serving_size_g, PDO::PARAM_INT);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function readAll() {
        $query = "SELECT food_id, name, calories, protein_g, carbs_g, fat_g, serving_size_g, created_at, updated_at
                  FROM " . $this->table_name . "
                  ORDER BY name ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt;
    }

    public function findById() {
        $query = "SELECT food_id, name, calories, protein_g, carbs_g, fat_g, serving_size_g, created_at, updated_at
                  FROM " . $this->table_name . "
                  WHERE food_id = ?
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->food_id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->food_id = $row['food_id'];
            $this->name = $row['name'];
            $this->calories = $row['calories'];
            $this->protein_g = $row['protein_g'];
            $this->carbs_g = $row['carbs_g'];
            $this->fat_g = $row['fat_g'];
            $this->serving_size_g = $row['serving_size_g'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return true;
        }

        return false;
    }

    public function findByName() {
        $query = "SELECT food_id, name, calories, protein_g, carbs_g, fat_g, serving_size_g, created_at, updated_at
                  FROM " . $this->table_name . "
                  WHERE name = ?
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->name);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->food_id = $row['food_id'];
            $this->name = $row['name'];
            $this->calories = $row['calories'];
            $this->protein_g = $row['protein_g'];
            $this->carbs_g = $row['carbs_g'];
            $this->fat_g = $row['fat_g'];
            $this->serving_size_g = $row['serving_size_g'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return true;
        }

        return false;
    }

    public function update() {
        $query = "UPDATE " . $this->table_name . "
                  SET name=:name, calories=:calories, protein_g=:protein_g, carbs_g=:carbs_g, fat_g=:fat_g, serving_size_g=:serving_size_g, updated_at = CURRENT_TIMESTAMP
                  WHERE food_id = :food_id";

        $stmt = $this->conn->prepare($query);

        $this->food_id = htmlspecialchars(strip_tags($this->food_id));
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->calories = htmlspecialchars(strip_tags($this->calories));
        $this->protein_g = htmlspecialchars(strip_tags($this->protein_g));
        $this->carbs_g = htmlspecialchars(strip_tags($this->carbs_g));
        $this->fat_g = htmlspecialchars(strip_tags($this->fat_g)); // 이 라인 수정 없음
        $this->serving_size_g = htmlspecialchars(strip_tags($this->serving_size_g));

        $stmt->bindParam(":food_id", $this->food_id, PDO::PARAM_INT);
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":calories", $this->calories, PDO::PARAM_INT);
        $stmt->bindParam(":protein_g", $this->protein_g);
        $stmt->bindParam(":carbs_g", $this->carbs_g);
        $stmt->bindParam(":fat_g", $this->fat_g); // <------------------ 🚨 여기가 수정된 부분입니다!
        $stmt->bindParam(":serving_size_g", $this->serving_size_g, PDO::PARAM_INT);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE food_id = :food_id";

        $stmt = $this->conn->prepare($query);

        $this->food_id = htmlspecialchars(strip_tags($this->food_id));
        $stmt->bindParam(':food_id', $this->food_id, PDO::PARAM_INT);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
}