<?php
// app/Models/MealRecord.php

namespace App\Models;

use PDO;
use PDOException;

class MealRecord {
    private $conn;
    private $table_name = "MealRecords";
    private $food_items_table_name = "FoodItems"; // FoodItems 테이블 이름 추가

    public $record_id;
    public $user_id;
    public $food_id;
    public $meal_type;
    public $serving_size_g;
    public $record_date;
    public $created_at;
    public $updated_at;

    // FoodItems에서 가져올 추가 정보
    public $food_name;
    public $food_calories;
    public $food_protein_g;
    public $food_carbs_g;
    public $food_fat_g;


    public function __construct() {
        $database = Database::getInstance();
        $this->conn = $database->getConnection();
    }

    // 새로운 식사 기록 생성
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                  SET user_id=:user_id, food_id=:food_id, meal_type=:meal_type, serving_size_g=:serving_size_g, record_date=:record_date";

        $stmt = $this->conn->prepare($query);

        // HTML 태그 및 특수 문자 제거 (보안)
        $this->user_id = htmlspecialchars(strip_tags($this->user_id));
        $this->food_id = htmlspecialchars(strip_tags($this->food_id));
        $this->meal_type = htmlspecialchars(strip_tags($this->meal_type));
        $this->serving_size_g = htmlspecialchars(strip_tags($this->serving_size_g));
        $this->record_date = htmlspecialchars(strip_tags($this->record_date));

        // 파라미터 바인딩
        $stmt->bindParam(":user_id", $this->user_id, PDO::PARAM_INT);
        $stmt->bindParam(":food_id", $this->food_id, PDO::PARAM_INT);
        $stmt->bindParam(":meal_type", $this->meal_type);
        $stmt->bindParam(":serving_size_g", $this->serving_size_g); // DECIMAL은 PDO::PARAM_STR로 자동 처리될 수 있음
        $stmt->bindParam(":record_date", $this->record_date);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId(); // 생성된 record_id 반환
        }
        return false;
    }

    // 모든 식사 기록 조회 (FoodItems 정보 JOIN)
    public function readAll() {
        $query = "SELECT
                    mr.record_id, mr.user_id, mr.food_id, mr.meal_type, mr.serving_size_g, mr.record_date, mr.created_at, mr.updated_at,
                    fi.name as food_name, fi.calories as food_calories, fi.protein_g as food_protein_g, fi.carbs_g as food_carbs_g, fi.fat_g as food_fat_g
                  FROM " . $this->table_name . " mr
                  LEFT JOIN " . $this->food_items_table_name . " fi
                  ON mr.food_id = fi.food_id
                  ORDER BY mr.record_date DESC, mr.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt;
    }

    // 특정 식사 기록 (record_id) 조회 (FoodItems 정보 JOIN)
    public function findById() {
        $query = "SELECT
                    mr.record_id, mr.user_id, mr.food_id, mr.meal_type, mr.serving_size_g, mr.record_date, mr.created_at, mr.updated_at,
                    fi.name as food_name, fi.calories as food_calories, fi.protein_g as food_protein_g, fi.carbs_g as food_carbs_g, fi.fat_g as food_fat_g
                  FROM " . $this->table_name . " mr
                  LEFT JOIN " . $this->food_items_table_name . " fi
                  ON mr.food_id = fi.food_id
                  WHERE mr.record_id = ?
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->record_id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->record_id = $row['record_id'];
            $this->user_id = $row['user_id'];
            $this->food_id = $row['food_id'];
            $this->meal_type = $row['meal_type'];
            $this->serving_size_g = $row['serving_size_g'];
            $this->record_date = $row['record_date'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            // JOIN을 통해 가져온 FoodItems 정보 저장
            $this->food_name = $row['food_name'];
            $this->food_calories = $row['food_calories'];
            $this->food_protein_g = $row['food_protein_g'];
            $this->food_carbs_g = $row['food_carbs_g'];
            $this->food_fat_g = $row['food_fat_g'];
            return true;
        }
        return false;
    }

    // 특정 사용자 (user_id)의 식사 기록 모두 조회 (FoodItems 정보 JOIN)
    public function findByUser() {
        $query = "SELECT
                    mr.record_id, mr.user_id, mr.food_id, mr.meal_type, mr.serving_size_g, mr.record_date, mr.created_at, mr.updated_at,
                    fi.name as food_name, fi.calories as food_calories, fi.protein_g as food_protein_g, fi.carbs_g as food_carbs_g, fi.fat_g as food_fat_g
                  FROM " . $this->table_name . " mr
                  LEFT JOIN " . $this->food_items_table_name . " fi
                  ON mr.food_id = fi.food_id
                  WHERE mr.user_id = :user_id
                  ORDER BY mr.record_date DESC, mr.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt; // 여러 레코드를 반환할 수 있으므로, stmt 객체 자체를 반환
    }

    // 식사 기록 업데이트
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                  SET user_id=:user_id, food_id=:food_id, meal_type=:meal_type, serving_size_g=:serving_size_g, record_date=:record_date, updated_at = CURRENT_TIMESTAMP
                  WHERE record_id = :record_id";

        $stmt = $this->conn->prepare($query);

        // HTML 태그 및 특수 문자 제거 (보안)
        $this->record_id = htmlspecialchars(strip_tags($this->record_id));
        $this->user_id = htmlspecialchars(strip_tags($this->user_id));
        $this->food_id = htmlspecialchars(strip_tags($this->food_id));
        $this->meal_type = htmlspecialchars(strip_tags($this->meal_type));
        $this->serving_size_g = htmlspecialchars(strip_tags($this->serving_size_g));
        $this->record_date = htmlspecialchars(strip_tags($this->record_date));

        // 파라미터 바인딩
        $stmt->bindParam(":record_id", $this->record_id, PDO::PARAM_INT);
        $stmt->bindParam(":user_id", $this->user_id, PDO::PARAM_INT);
        $stmt->bindParam(":food_id", $this->food_id, PDO::PARAM_INT);
        $stmt->bindParam(":meal_type", $this->meal_type);
        $stmt->bindParam(":serving_size_g", $this->serving_size_g);
        $stmt->bindParam(":record_date", $this->record_date);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // 식사 기록 삭제
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE record_id = :record_id";

        $stmt = $this->conn->prepare($query);

        $this->record_id = htmlspecialchars(strip_tags($this->record_id));
        $stmt->bindParam(':record_id', $this->record_id, PDO::PARAM_INT);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
}