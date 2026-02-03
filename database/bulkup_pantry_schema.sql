-- bulkup_pantry_schema.sql
-- (BulkUp Pantry プロジェクトの完全なデータベーススキーマ)

-- 🚨🚨🚨 重要: 既存のデータベースがあれば削除し、新しく開始します。(注意: 既存のデータはすべて削除されます！) 🚨🚨🚨
DROP DATABASE IF EXISTS bulkup_pantry;

-- bulkup_pantry データベースを生成します。
CREATE DATABASE bulkup_pantry CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- bulkup_pantry データベースを使用すると宣言します。
USE bulkup_pantry;

-- 1. Users テーブル (ユーザープロファイル)
-- ユーザーのログイン、会員登録などに使用される基本的なユーザー情報を保存します。
DROP TABLE IF EXISTS `Users`; -- テーブルが存在すれば削除
CREATE TABLE `Users` (
    `user_id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL, -- セキュリティのためパスワードはハッシュ値で保存
    `email` VARCHAR(100) UNIQUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 📝📝📝 テスト用ユーザーデータ挿入 📝📝📝
-- user_idが1のテストユーザーを事前に作成します。
INSERT INTO `Users` (`username`, `password_hash`, `email`) VALUES
('test_yeonwoo', '$2y$10$wE1/gJ2oA9.cM2s.p.qAru3xY/1iVj3tQ5l.v.D.zQ.xM7G5k.xQ.', 'test@example.com');
-- 参考: password_hashは 'testpassword123' を暗号化した値です。


-- 2. UserSettings テーブル (ユーザー個人設定)
-- 各ユーザーの目標、身体情報、嗜好など、カスタマイズされたデータを保存します。
DROP TABLE IF EXISTS `UserSettings`; -- テーブルが存在すれば削除
CREATE TABLE `UserSettings` (
    `setting_id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `target_weight` DECIMAL(5,2), -- 目標体重
    `height` DECIMAL(5,2),        -- 身長
    `activity_level` ENUM('sedentary', 'lightly_active', 'moderately_active', 'very_active', 'super_active') DEFAULT 'moderately_active', -- 活動レベル
    `daily_budget` DECIMAL(10,2), -- 一日あたりの食費予算
    `preferred_foods` TEXT,       -- 嗜好食品リスト (カンマ区切り、JSONなど)
    `disliked_foods` TEXT,        -- 嫌いな食品リスト (カンマ区切り、JSONなど)
    `dietary_preferences` TEXT,   -- その他の食단嗜好 (例: ベジタリアン)
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `Users`(`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 3. Products テーブル (食재료 기본 정보) - **推薦エンジン用スキーマ**
-- スーパーマーケットのチラシなどから抽出した食재료の栄養および価格基本情報を保存します。
-- `unit_g` と `perishable_score` が追加されています。
DROP TABLE IF EXISTS `Products`; -- テーブルが存在すれば削除
CREATE TABLE `Products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY, -- product_id は不要、id で統一
    `product_name` VARCHAR(255) NOT NULL UNIQUE,
    `protein_per_100g` FLOAT NOT NULL,
    `carbs_per_100g` FLOAT NOT NULL,
    `fat_per_100g` FLOAT NOT NULL,
    `calories_per_100g` FLOAT NOT NULL,
    `unit_price` FLOAT NOT NULL,
    `unit_type` VARCHAR(50) NOT NULL,
    `unit_g` FLOAT NOT NULL DEFAULT 0.0,            -- 購入単位あたりの総グラム数
    `perishable_score` INT NOT NULL DEFAULT 1,     -- 傷みやすさスコア (1:低い, 2:中, 3:高い)
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 4. Recipes テーブル (レシピ情報) - **推薦エンジン用スキーマ**
-- app.pyの`processed_recipes`が持つ情報をデータベースへ移行するためのスキーマです。
-- `recipes.json`の情報を永続化する。
DROP TABLE IF EXISTS `Recipes`; -- テーブルが存在すれば削除
CREATE TABLE `Recipes` (
    `recipe_id` VARCHAR(255) PRIMARY KEY, -- recipes.json の recipe_id をそのまま利用
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `main_category` VARCHAR(50), 
    `meal_type_preference` JSON NOT NULL, -- JSON形式で保存 (例: ["Lunch", "Dinner"])
    `servings` INT NOT NULL,              -- 一度調理した場合に賄える食事の数 (1または2)
    `is_side_dish` BOOLEAN NOT NULL DEFAULT FALSE,
    `ingredients_json` JSON NOT NULL,     -- JSON形式で材料リストを保存 (加工後の詳細情報を含む)
    `total_calories` FLOAT NOT NULL,
    `total_protein_g` FLOAT NOT NULL,
    `total_carbs_g` FLOAT NOT NULL,
    `total_fat_g` FLOAT NOT NULL,
    `total_cost_all_ingredients` FLOAT NOT NULL, -- 全材料費
    `cost_of_main_ingredients_only` FLOAT NOT NULL, -- 主要材料費 (PuLPの目的関数用)
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 5. MealRecords テーブル (ユーザーの食단記録)
-- 各ユーザーがいつ、何を、どれくらい食べたかを記録します。User と Recipes を参照します。
-- FoodsItems は推薦エンジンの直接的なフローから外れるため、ここでは Recipe ベースで再定義。
DROP TABLE IF EXISTS `MealRecords`; -- テーブルが存在すれば削除
CREATE TABLE `MealRecords` (
    `record_id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,                       -- 食단を記録したユーザー (Users テーブル参照)
    `meal_date` DATE NOT NULL,
    `meal_type` ENUM('Breakfast', 'Lunch', 'Dinner', 'Snack', 'Other') NOT NULL, -- 食단タイプ
    `recipe_id` VARCHAR(255),                     -- 摂取したレシピ (Recipes テーブル参照)
    `custom_meal_name` VARCHAR(255),              -- レシピを使わない場合の記録 (例: 外食、単一食단)
    `actual_calories` FLOAT,
    `actual_protein_g` FLOAT,
    `actual_carbs_g` FLOAT,
    `actual_fat_g` FLOAT,
    `cost_incurred` FLOAT,                       -- その食단で消費されたコスト (オプション)
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (`user_id`) REFERENCES `Users`(`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`recipe_id`) REFERENCES `Recipes`(`recipe_id`) ON DELETE SET NULL -- レシピが削除されても記録は残す
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- FoodItems 테이블은 현재 추천 엔진의 직접적인 흐름에서 Products와 Recipes로 대체되었기 때문에,
-- 만약 FoodItems가 필요하다면 그 용도에 맞춰 스키마를 정의해야 합니다.
-- 예를 들어, 특정 벌크업 보조식품 목록 관리 등.
-- 현재까지의 논의 흐름에서는 직접적으로 사용되지 않으므로, 이 스키마에서는 제외합니다.
-- 만약 사용자가 FoodItems 테이블에 대한 구체적인 사용처와 스키마를 요청한다면 추가할 수 있습니다.
