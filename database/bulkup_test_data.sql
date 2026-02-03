-- bulkup_test_data.sql
-- BulkUp-Pantry 프로젝트의 테스트 데이터 삽입 스크립트입니다.
-- 이 스크립트를 실행하기 전에 'bulkup_pantry' 데이터베이스와 모든 테이블이 생성되어 있어야 합니다.

-- 'bulkup_pantry' 데이터베이스를 사용합니다.
USE bulkup_pantry;

-- 주의: 동일한 데이터가 이미 존재하는 경우 오류가 발생할 수 있습니다 (PRIMARY KEY, UNIQUE 제약조건).
-- 기존 테스트 데이터를 초기화하려면 DELETE 문을 먼저 실행하거나, 스키마 전체를 재생성해야 합니다.

-- 📝📝📝 1. 테스트용 사용자 데이터 삽입 📝📝📝
-- user_id가 1인 테스트 사용자를 삽입합니다.
-- (이미 Users 테이블에 test_yeonwoo 사용자가 있다면 이 INSERT 문은 생략해도 됩니다.)
INSERT IGNORE INTO Users (user_id, username, password_hash, email) VALUES
(1, 'test_yeonwoo', '$2y$10$wE1/gJ2oA9.cM2s.p.qAru3xY/1iVj3tQ5l.v.D.zQ.xM7G5k.xQ.', 'test@example.com');
-- 참고: password_hash는 'testpassword123'을 암호화한 값입니다.
-- IGNORE 키워드를 사용하면 user_id 1이 이미 있어도 오류 없이 건너뜁니다.


-- 📝📝📝 2. 테스트용 음식 아이템 데이터 삽입 📝📝📝
-- food_id가 1인 테스트용 닭가슴살을 삽입합니다.
-- (이미 FoodItems 테이블에 Test 닭가슴살이 있다면 이 INSERT 문은 생략해도 됩니다.)
INSERT IGNORE INTO FoodItems (food_id, name, calories, protein_g, carbs_g, fat_g, serving_size_g) VALUES
(1, 'Test 닭가슴살', 230, 46.00, 0.00, 5.00, 200);
-- IGNORE 키워드를 사용하면 food_id 1이 이미 있어도 오류 없이 건너뜁니다.


-- 📝📝📝 3. 테스트용 식사 기록 데이터 삽입 📝📝📝
-- user_id가 1인 테스트 사용자의 식사 기록을 삽입합니다.
INSERT INTO MealRecords (user_id, food_id, meal_type, serving_size_g, record_date) VALUES
(1, 1, 'breakfast', 250.0, '2026-01-19'),
(1, 1, 'lunch', 300.0, '2026-01-20'),
(1, 1, 'dinner', 350.0, '2026-01-20'),
(1, 1, 'snack', 100.0, '2026-01-20');
