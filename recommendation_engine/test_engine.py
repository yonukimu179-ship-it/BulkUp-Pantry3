# BulkUp-Pantry/recommendation_engine/test_engine.py

import requests
import json
import subprocess # 라이브러리 자동 설치를 위해 추가

# 추천 엔진 서버의 URL
ENGINE_URL = "http://127.0.0.1:5000/recommend"

# 테스트용 사용자 요청 데이터
test_user_request = {
    "user_id": 1,
    "target_calories": 2500,
    "budget_per_day": 1500,
    "duration_days": 3,
    "user_details": {
        "gender": "male",
        "age": 26,
        "height_cm": 182.7,
        "weight_kg": 64,
        "activity_level": "moderately_active",
        "diet_goal": "bulk_up"
    }
}

def test_recommendation_engine():
    print(f"--- 추천 엔진 테스트 시작 (URL: {ENGINE_URL}) ---")
    print(f"전송할 데이터: {json.dumps(test_user_request, indent=2, ensure_ascii=False)}")

    try:
        response = requests.post(ENGINE_URL, json=test_user_request)

        if response.status_code == 200:
            print("\n✅ 요청 성공!")
            print("--- 응답 내용 ---")
            print(json.dumps(response.json(), indent=2, ensure_ascii=False))
        else:
            print(f"\n❌ 요청 실패! 상태 코드: {response.status_code}")
            print("--- 에러 응답 ---")
            print(response.text)

    except requests.exceptions.ConnectionError as e:
        print(f"\n❌ 연결 실패: 추천 엔진 서버가 실행 중인지 확인하세요! ({e})")
    except Exception as e:
        print(f"\n❌ 알 수 없는 오류 발생: {e}")

    print("\n--- 추천 엔진 테스트 종료 ---")

if __name__ == '__main__':
    # requests 라이브러리 설치 확인 및 설치
    try:
        import requests
    except ImportError:
        print("requests 라이브러리가 설치되어 있지 않습니다. 설치합니다.")
        subprocess.check_call(['pip', 'install', 'requests'])
        print("requests 라이브러리 설치 완료. 다시 스크립트를 실행해주세요.")
        exit() # 설치 후 다시 실행하도록 종료
    
    test_recommendation_engine()