# 📈 BulkUp-Pantry - 추천 엔진 (Recommendation Engine) 📈

**파일은 이 상태 그대로 유지하며, 다른 컴퓨터에서 추천 엔진을 실행하기 위한 간략 가이드입니다.**

---

## 🚀 시작하기 (Get Started)

### 📋 사전 준비 (Prerequisites)

*   **Python 3.x** 설치 필수 (권장: Python 3.8 이상)

### 📦 설치 및 실행 (Setup & Run)

`recommendation_engine` 폴더 (즉, `app.py` 파일이 있는 곳)에서 터미널을 열고 다음 명령어를 순서대로 입력합니다.

1.  **가상 환경 생성 및 활성화:**
    ```bash
    python -m venv venv
    # Windows:
    .\venv\Scripts\activate
    # macOS/Linux:
    # source venv/bin/activate
    ```

2.  **필요한 라이브러리 설치:**
    ```bash
    pip install Flask Flask-Cors
    ```

3.  **Flask 서버 실행:**
    ```bash
    flask run
    # 또는 python app.py
    ```

    *   서버가 정상적으로 실행되면 터미널에 `Running on http://127.0.0.1:5000`과 같은 메시지가 표시됩니다.

---

## 🧪 동작 확인 (Verification)

*   **웹 브라우저**: `http://localhost:5000` 접속 시 "Hello, Flask Recommendation Engine!" 메시지 확인
*   **Postman**: `POST http://localhost:5000/recommend` 요청 시 (`Content-Type: application/json` 헤더와 `{}` 빈 JSON 바디로) 응답 확인

---

**작성자**: 천재 김연우