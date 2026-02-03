// frontend/src/app/meal-records/page.js
import React from 'react';

// PHP 백엔드 API의 기본 URL
// 김연우7872님의 XAMPP 설정에 따라 경로를 조절해주세요!
// 예: http://localhost/BulkUp-Pantry/php_backend/public
const API_BASE_URL = "http://localhost/BulkUp-Pantry/php_backend/public";

async function getMealRecords(userId) {
  try {
    const response = await fetch(`${API_BASE_URL}/mealrecords/user/${userId}`, {
      // Next.js 서버 컴포넌트는 기본적으로 캐싱을 하므로,
      // 매번 새로운 데이터를 가져오려면 캐시를 비활성화하는 옵션을 추가할 수 있어요.
      cache: 'no-store', // 데이터가 자주 바뀔 경우 (예: 기록 추가 후 바로 반영)
    });

    if (!response.ok) {
      const errorData = await response.json();
      throw new Error(`API 요청 실패: ${response.status} - ${errorData.message}`);
    }

    const data = await response.json();
    return data.records || []; // records 배열이 없으면 빈 배열 반환
  } catch (error) {
    console.error("식사 기록을 가져오는 중 오류 발생:", error);
    return []; // 오류 발생 시 빈 배열 반환
  }
}

export default async function MealRecordsPage() {
  const TEST_USER_ID = 1; // 테스트할 사용자 ID (우리가 DB에 넣어둔 user_id)
  const mealRecords = await getMealRecords(TEST_USER_ID);

  return (
    <div style={{ padding: '20px', fontFamily: 'Arial, sans-serif' }}>
      <h1>{TEST_USER_ID}번 사용자의 식사 기록</h1>

      {mealRecords.length === 0 ? (
        <p>아직 식사 기록이 없거나, 데이터를 가져오는 데 실패했습니다.</p>
      ) : (
        <ul style={{ listStyleType: 'none', padding: 0 }}>
          {mealRecords.map(record => (
            <li key={record.record_id} style={{
              border: '1px solid #ddd',
              borderRadius: '8px',
              padding: '15px',
              marginBottom: '10px',
              backgroundColor: '#f9f9f9'
            }}>
              <p><strong>기록 ID:</strong> {record.record_id}</p>
              <p><strong>식사 종류:</strong> {record.meal_type}</p>
              <p><strong>섭취량 (g):</strong> {record.serving_size_g}</p>
              <p><strong>기록 날짜:</strong> {record.record_date}</p>
              
              {/* --- 추가된 FoodItems 정보 표시 시작 --- */}
              <div style={{ borderTop: '1px dashed #eee', marginTop: '10px', paddingTop: '10px' }}>
                <p><strong>음식명:</strong> {record.food_name || 'N/A'}</p>
                <p><strong>칼로리:</strong> {record.food_calories || 0} kcal</p>
                <p><strong>단백질:</strong> {record.food_protein_g || 0} g</p>
                <p><strong>탄수화물:</strong> {record.food_carbs_g || 0} g</p>
                <p><strong>지방:</strong> {record.food_fat_g || 0} g</p>
              </div>
              {/* --- 추가된 FoodItems 정보 표시 끝 --- */}

              <p style={{ fontSize: '0.8em', color: '#666', marginTop: '10px' }}>
                생성일: {new Date(record.created_at).toLocaleString()} | 수정일: {new Date(record.updated_at).toLocaleString()}
              </p>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
