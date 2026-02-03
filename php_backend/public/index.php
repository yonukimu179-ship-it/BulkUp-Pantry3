<?php
// public/index.php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Models\User;
use App\Models\FoodItem;
use App\Models\MealRecord;

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Content-Length, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$requestMethod = $_SERVER['REQUEST_METHOD'];

// --- URL 경로 파싱 로직 (XAMPP htdocs 환경 대응) ---
$requestUri = $_SERVER['REQUEST_URI'];
$scriptName = $_SERVER['SCRIPT_NAME'];

$scriptDir = dirname($scriptName);

$apiPathString = substr($requestUri, strlen($scriptDir));
$apiPath = array_filter(explode('/', trim($apiPathString, '/')), 'strlen');
// --- URL 경로 파싱 로직 끝 ---


// --- API 라우팅 시작 ---

// 첫 번째 경로 부분이 'users'인 경우
if (isset($apiPath[0]) && $apiPath[0] === 'users') {
    $user = new User();
    $data = json_decode(file_get_contents("php://input"));

    if ($requestMethod === 'POST' || $requestMethod === 'PUT') {
        if (is_null($data)) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid or empty JSON body received."]);
            exit();
        }
    }

    $identifier_from_url = isset($apiPath[1]) ? $apiPath[1] : null;

    switch ($requestMethod) {
        case 'POST': // /users
            if (!empty($data->username) && !empty($data->email) && !empty($data->password)) {
                $user->username = $data->username;
                $user->email = $data->email;
                $user->password_hash = password_hash($data->password, PASSWORD_DEFAULT);
                $new_user_id = $user->create();
                if ($new_user_id !== false) {
                    http_response_code(201);
                    echo json_encode(["message" => "User was created.", "user_id" => $new_user_id]);
                } else {
                    http_response_code(503);
                    echo json_encode(["message" => "Unable to create user."]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["message" => "Unable to create user. Data is incomplete."]);
            }
            break;

        case 'GET': // /users/{username} 또는 /users/{user_id}
            if ($identifier_from_url) {
                if (is_numeric($identifier_from_url)) {
                    $user->user_id = (int)$identifier_from_url;
                    if ($user->findById()) {
                         http_response_code(200);
                        echo json_encode([
                            "user_id" => $user->user_id,
                            "username" => $user->username,
                            "email" => $user->email,
                            "created_at" => $user->created_at,
                            "updated_at" => $user->updated_at
                        ]);
                    } else {
                        http_response_code(404);
                        echo json_encode(["message" => "User not found by ID."]);
                    }
                } else {
                    $user->username = $identifier_from_url;
                    if ($user->findByUsername()) {
                        http_response_code(200);
                        echo json_encode([
                            "user_id" => $user->user_id,
                            "username" => $user->username,
                            "email" => $user->email,
                            "created_at" => $user->created_at,
                            "updated_at" => $user->updated_at
                        ]);
                    } else {
                        http_response_code(404);
                        echo json_encode(["message" => "User not found by username."]);
                    }
                }
            } else {
                http_response_code(400);
                echo json_encode(["message" => "Username or User ID required for GET request. Format: /users/{username} or /users/{user_id}"]);
            }
            break;

        case 'PUT': // /users/{user_id}
            if ($identifier_from_url && is_numeric($identifier_from_url) && !empty($data->email)) {
                $user->user_id = (int)$identifier_from_url;
                $user->email = $data->email;
                if ($user->findById()) {
                    if ($user->update()) {
                        http_response_code(200);
                        echo json_encode(["message" => "User was updated.", "user_id" => $user->user_id]);
                    } else {
                        http_response_code(503);
                        echo json_encode(["message" => "Unable to update user."]);
                    }
                } else {
                    http_response_code(404);
                    echo json_encode(["message" => "User for update not found."]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["message" => "Unable to update user. User ID (numeric) or Email is incomplete. Format: /users/{user_id} with JSON body { \"email\": \"new@example.com\" }"]);
            }
            break;

        case 'DELETE': // /users/{user_id}
            if ($identifier_from_url && is_numeric($identifier_from_url)) {
                $user->user_id = (int)$identifier_from_url;
                if ($user->findById()) {
                    if ($user->delete()) {
                        http_response_code(200);
                        echo json_encode(["message" => "User was deleted.", "user_id" => $user->user_id]);
                    } else {
                        http_response_code(503);
                        echo json_encode(["message" => "Unable to delete user."]);
                    }
                } else {
                    http_response_code(404);
                    echo json_encode(["message" => "User for delete not found."]);
                    }
                } else {
                http_response_code(400);
                echo json_encode(["message" => "Unable to delete user. User ID (numeric) is incomplete. Format: /users/{user_id}"]);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(["message" => "Method not allowed for /users."]);
            break;
    }
}
// 첫 번째 경로 부분이 'fooditems'인 경우
else if (isset($apiPath[0]) && $apiPath[0] === 'fooditems') {
    $foodItem = new FoodItem();
    $data = json_decode(file_get_contents("php://input"));

    if ($requestMethod === 'POST' || $requestMethod === 'PUT') {
        if (is_null($data)) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid or empty JSON body received."]);
            exit();
        }
    }

    $identifier_from_url = isset($apiPath[1]) ? $apiPath[1] : null;

    switch ($requestMethod) {
        case 'POST': // FoodItem 생성: /fooditems
            if (
                isset($data->name) && $data->name !== '' &&
                isset($data->calories) && $data->calories !== '' &&
                isset($data->protein_g) && $data->protein_g !== '' &&
                isset($data->carbs_g) && $data->carbs_g !== '' &&
                isset($data->fat_g) && $data->fat_g !== ''
            ) {
                $foodItem->name = $data->name;
                $foodItem->calories = $data->calories;
                $foodItem->protein_g = $data->protein_g;
                $foodItem->carbs_g = $data->carbs_g;
                $foodItem->fat_g = $data->fat_g;
                $foodItem->serving_size_g = $data->serving_size_g ?? null;

                $new_food_id = $foodItem->create();
                if ($new_food_id !== false) {
                    http_response_code(201); // Created
                    echo json_encode(["message" => "FoodItem was created.", "food_id" => $new_food_id]);
                } else {
                    http_response_code(503); // Service Unavailable
                    echo json_encode(["message" => "Unable to create FoodItem."]);
                }
            } else {
                http_response_code(400); // Bad Request
                echo json_encode(["message" => "Unable to create FoodItem. Data is incomplete. (name, calories, protein, carbs, fat are required)"]);
            }
            break;

        case 'GET':
            if ($identifier_from_url) { // /fooditems/{food_id}
                if (is_numeric($identifier_from_url)) { // ID로 조회
                    $foodItem->food_id = (int)$identifier_from_url;
                    if ($foodItem->findById()) {
                        http_response_code(200);
                        echo json_encode([
                            "food_id" => $foodItem->food_id,
                            "name" => $foodItem->name,
                            "calories" => $foodItem->calories,
                            "protein_g" => $foodItem->protein_g,
                            "carbs_g" => $foodItem->carbs_g,
                            "fat_g" => $foodItem->fat_g,
                            "serving_size_g" => $foodItem->serving_size_g,
                            "created_at" => $foodItem->created_at,
                            "updated_at" => $foodItem->updated_at
                        ]);
                    } else {
                        http_response_code(404); // Not Found
                        echo json_encode(["message" => "FoodItem not found by ID."]);
                    }
                }
            } else { // /fooditems (모든 FoodItem 조회)
                $stmt = $foodItem->readAll();
                $foodItems_arr = array();
                $foodItems_arr["records"] = array();

                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    extract($row);
                    $foodItem_item = array(
                        "food_id" => (int)$food_id,
                        "name" => $name,
                        "calories" => (int)$calories,
                        "protein_g" => (float)$protein_g,
                        "carbs_g" => (float)$carbs_g,
                        "fat_g" => (float)$fat_g,
                        "serving_size_g" => $serving_size_g ? (int)$serving_size_g : null,
                        "created_at" => $created_at,
                        "updated_at" => $updated_at
                    );
                    array_push($foodItems_arr["records"], $foodItem_item);
                }
                http_response_code(200);
                echo json_encode($foodItems_arr);
            }
            break;

        case 'PUT': // FoodItem 업데이트: /fooditems/{food_id}
            if (
                $identifier_from_url && is_numeric($identifier_from_url) &&
                isset($data->name) && $data->name !== '' &&
                isset($data->calories) && $data->calories !== '' &&
                isset($data->protein_g) && $data->protein_g !== '' &&
                isset($data->carbs_g) && $data->carbs_g !== '' &&
                isset($data->fat_g) && $data->fat_g !== ''
            ) {
                $foodItem->food_id = (int)$identifier_from_url;
                $foodItem->name = $data->name;
                $foodItem->calories = $data->calories;
                $foodItem->protein_g = $data->protein_g;
                $foodItem->carbs_g = $data->carbs_g;
                $foodItem->fat_g = $data->fat_g;
                $foodItem->serving_size_g = $data->serving_size_g ?? null;

                if ($foodItem->findById()) {
                    if ($foodItem->update()) {
                        http_response_code(200);
                        echo json_encode(["message" => "FoodItem was updated.", "food_id" => $foodItem->food_id]);
                    } else {
                        http_response_code(503);
                        echo json_encode(["message" => "Unable to update FoodItem."]);
                    }
                } else {
                    http_response_code(404);
                    echo json_encode(["message" => "FoodItem for update not found."]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["message" => "Unable to update FoodItem. Missing food_id (numeric) or incomplete data."]);
            }
            break;

        case 'DELETE': // FoodItem 삭제: /fooditems/{food_id}
            if ($identifier_from_url && is_numeric($identifier_from_url)) {
                $foodItem->food_id = (int)$identifier_from_url;
                if ($foodItem->findById()) {
                    if ($foodItem->delete()) {
                        http_response_code(200);
                        echo json_encode(["message" => "FoodItem was deleted.", "food_id" => $foodItem->food_id]);
                    } else {
                        http_response_code(503);
                        echo json_encode(["message" => "Unable to delete FoodItem."]);
                    }
                } else {
                    http_response_code(404);
                    echo json_encode(["message" => "FoodItem for delete not found."]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["message" => "Unable to delete FoodItem. Missing food_id (numeric)."]);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(["message" => "Method not allowed for the requested resource."]);
            break;
    }
}
// 첫 번째 경로 부분이 'mealrecords'인 경우
else if (isset($apiPath[0]) && $apiPath[0] === 'mealrecords') {
    $mealRecord = new MealRecord();
    $data = json_decode(file_get_contents("php://input"));

    if ($requestMethod === 'POST' || $requestMethod === 'PUT') {
        if (is_null($data)) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid or empty JSON body received."]);
            exit();
        }
    }

    $identifier_from_url = isset($apiPath[1]) ? $apiPath[1] : null;

    switch ($requestMethod) {
        case 'POST': // 식사 기록 생성: /mealrecords
            if (
                isset($data->user_id) && $data->user_id !== '' &&
                isset($data->food_id) && $data->food_id !== '' &&
                isset($data->meal_type) && $data->meal_type !== '' &&
                isset($data->serving_size_g) && $data->serving_size_g !== '' &&
                isset($data->record_date) && $data->record_date !== ''
            ) {
                $mealRecord->user_id = $data->user_id;
                $mealRecord->food_id = $data->food_id;
                $mealRecord->meal_type = $data->meal_type;
                $mealRecord->serving_size_g = $data->serving_size_g;
                $mealRecord->record_date = $data->record_date;

                $new_record_id = $mealRecord->create();
                if ($new_record_id !== false) {
                    http_response_code(201); // Created
                    echo json_encode(["message" => "MealRecord was created.", "record_id" => $new_record_id]);
                } else {
                    http_response_code(503); // Service Unavailable
                    echo json_encode(["message" => "Unable to create MealRecord."]);
                }
            } else {
                http_response_code(400); // Bad Request
                echo json_encode(["message" => "Unable to create MealRecord. Data is incomplete. (user_id, food_id, meal_type, serving_size_g, record_date are required)"]);
            }
            break;

        case 'GET': // 식사 기록 조회: /mealrecords, /mealrecords/{record_id}, /mealrecords/user/{user_id}
            if ($identifier_from_url) {
                // /mealrecords/user/{user_id} 형태인지 확인
                if (isset($apiPath[1]) && $apiPath[1] === 'user' && isset($apiPath[2]) && is_numeric($apiPath[2])) {
                    $mealRecord->user_id = (int)$apiPath[2];
                    $stmt = $mealRecord->findByUser();
                    $mealRecords_arr = array();
                    $mealRecords_arr["records"] = array();

                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        extract($row);
                        $mealRecord_item = array(
                            "record_id" => (int)$record_id,
                            "user_id" => (int)$user_id,
                            "food_id" => (int)$food_id,
                            "meal_type" => $meal_type,
                            "serving_size_g" => (float)$serving_size_g,
                            "record_date" => $record_date,
                            "created_at" => $created_at,
                            "updated_at" => $updated_at,
                            // --- FoodItems 정보 추가 시작 ---
                            "food_name" => $food_name,
                            "food_calories" => (int)$food_calories,
                            "food_protein_g" => (float)$food_protein_g,
                            "food_carbs_g" => (float)$food_carbs_g,
                            "food_fat_g" => (float)$food_fat_g
                            // --- FoodItems 정보 추가 끝 ---
                        );
                        array_push($mealRecords_arr["records"], $mealRecord_item);
                    }
                    http_response_code(200);
                    echo json_encode($mealRecords_arr);

                } else if (is_numeric($identifier_from_url)) { // /mealrecords/{record_id}
                    $mealRecord->record_id = (int)$identifier_from_url;
                    if ($mealRecord->findById()) {
                        http_response_code(200);
                        echo json_encode([
                            "record_id" => $mealRecord->record_id,
                            "user_id" => $mealRecord->user_id,
                            "food_id" => $mealRecord->food_id,
                            "meal_type" => $mealRecord->meal_type,
                            "serving_size_g" => (float)$mealRecord->serving_size_g,
                            "record_date" => $mealRecord->record_date,
                            "created_at" => $mealRecord->created_at,
                            "updated_at" => $mealRecord->updated_at,
                            // --- FoodItems 정보 추가 시작 ---
                            "food_name" => $mealRecord->food_name,
                            "food_calories" => (int)$mealRecord->food_calories,
                            "food_protein_g" => (float)$mealRecord->food_protein_g,
                            "food_carbs_g" => (float)$mealRecord->food_carbs_g,
                            "food_fat_g" => (float)$mealRecord->food_fat_g
                            // --- FoodItems 정보 추가 끝 ---
                        ]);
                    } else {
                        http_response_code(404); // Not Found
                        echo json_encode(["message" => "MealRecord not found by ID."]);
                    }
                } else {
                    http_response_code(400); // Bad Request
                    echo json_encode(["message" => "Invalid GET request for MealRecords."]);
                }
            } else { // /mealrecords (모든 MealRecord 조회)
                $stmt = $mealRecord->readAll();
                $mealRecords_arr = array();
                $mealRecords_arr["records"] = array();

                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    extract($row);
                    $mealRecord_item = array(
                        "record_id" => (int)$record_id,
                        "user_id" => (int)$user_id,
                        "food_id" => (int)$food_id,
                        "meal_type" => $meal_type,
                        "serving_size_g" => (float)$serving_size_g,
                        "record_date" => $record_date,
                        "created_at" => $created_at,
                        "updated_at" => $updated_at,
                        // --- FoodItems 정보 추가 시작 ---
                        "food_name" => $food_name,
                        "food_calories" => (int)$food_calories,
                        "food_protein_g" => (float)$food_protein_g,
                        "food_carbs_g" => (float)$food_carbs_g,
                        "food_fat_g" => (float)$food_fat_g
                        // --- FoodItems 정보 추가 끝 ---
                    );
                    array_push($mealRecords_arr["records"], $mealRecord_item);
                }
                http_response_code(200);
                echo json_encode($mealRecords_arr);
            }
            break;

        case 'PUT': // 식사 기록 업데이트: /mealrecords/{record_id}
            if (
                $identifier_from_url && is_numeric($identifier_from_url) &&
                isset($data->user_id) && $data->user_id !== '' &&
                isset($data->food_id) && $data->food_id !== '' &&
                isset($data->meal_type) && $data->meal_type !== '' &&
                isset($data->serving_size_g) && $data->serving_size_g !== '' &&
                isset($data->record_date) && $data->record_date !== ''
            ) {
                $mealRecord->record_id = (int)$identifier_from_url;
                $mealRecord->user_id = $data->user_id;
                $mealRecord->food_id = $data->food_id;
                $mealRecord->meal_type = $data->meal_type;
                $mealRecord->serving_size_g = $data->serving_size_g;
                $mealRecord->record_date = $data->record_date;

                if ($mealRecord->findById()) { // 기존 레코드 존재 여부 확인
                    if ($mealRecord->update()) {
                        http_response_code(200);
                        echo json_encode(["message" => "MealRecord was updated.", "record_id" => $mealRecord->record_id]);
                    } else {
                        http_response_code(503);
                        echo json_encode(["message" => "Unable to update MealRecord."]);
                    }
                } else {
                    http_response_code(404);
                    echo json_encode(["message" => "MealRecord for update not found."]);
                }
            } else {
                http_response_code(400); // Bad Request
                echo json_encode(["message" => "Unable to update MealRecord. Missing record_id (numeric) or incomplete data."]);
            }
            break;

        case 'DELETE': // 식사 기록 삭제: /mealrecords/{record_id}
            if ($identifier_from_url && is_numeric($identifier_from_url)) {
                $mealRecord->record_id = (int)$identifier_from_url;
                if ($mealRecord->findById()) { // 기존 레코드 존재 여부 확인
                    if ($mealRecord->delete()) {
                        http_response_code(200);
                        echo json_encode(["message" => "MealRecord was deleted.", "record_id" => $mealRecord->record_id]);
                    } else {
                        http_response_code(503);
                        echo json_encode(["message" => "Unable to delete MealRecord."]);
                    }
                } else {
                    http_response_code(404);
                    echo json_encode(["message" => "MealRecord for delete not found."]);
                }
            } else {
                http_response_code(400); // Bad Request
                echo json_encode(["message" => "Unable to delete MealRecord. Missing record_id (numeric)."]);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(["message" => "Method not allowed for the requested resource."]);
            break;
    }
}
// 아무 라우트에도 해당하지 않을 경우
else {
    http_response_code(404);
    echo json_encode(["message" => "The requested resource was not found."]);
}