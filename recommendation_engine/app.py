from flask import Flask, request, jsonify
import mysql.connector
from mysql.connector import Error

app = Flask(__name__)

db_config = {
    'host': 'localhost',
    'user': 'root',
    'password': '',
    'database': 'bulkup_pantry'
}

def get_db_connection():
    try:
        conn = mysql.connector.connect(**db_config)
        return conn
    except Error as e:
        print(f"DB 연결 오류: {e}")
        return None

@app.route('/')
def index():
    return "벌크업 판토리 서버 정상 작동 중! 화이팅! 💪"

@app.route('/api/products', methods=['GET'])
def api_get_products():
    conn = get_db_connection()
    if not conn:
        return jsonify({'error': 'DB 연결 실패'}),500
    cursor = conn.cursor(dictionary=True)
    cursor.execute("SELECT * FROM Products;")
    products = cursor.fetchall()
    cursor.close()
    conn.close()
    return jsonify(products)

@app.route('/api/recommend', methods=['POST'])
def api_recommend():
    data = request.get_json()
    budget = data.get('budget', 30000)
    protein_goal = data.get('protein_goal', 150)
    carbs_goal = data.get('carbs_goal', 200)
    fat_goal = data.get('fat_goal', 60)

    # 여기서 최적화 함수 호출
    from optimization import optimize_diet
    result = optimize_diet(budget, protein_goal, carbs_goal, fat_goal)
    if not result:
        return jsonify({'error': '조건을 만족하는 추천을 찾을 수 없습니다.'}), 400
    return jsonify(result)

if __name__ == '__main__':
    app.run(debug=True, port=8000)