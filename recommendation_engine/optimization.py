import pulp
import mysql.connector

db_config = {
    'host': 'localhost',
    'user': 'root',
    'password': '',
    'database': 'bulkup_pantry'
}

def fetch_products():
    conn = mysql.connector.connect(**db_config)
    cursor = conn.cursor(dictionary=True)
    cursor.execute("SELECT * FROM Products;")
    products = cursor.fetchall()
    cursor.close()
    conn.close()
    return products

def optimize_diet(budget, protein_goal, carbs_goal, fat_goal):
    products = fetch_products()

    prob = pulp.LpProblem("BulkUpDietOptimization", pulp.LpMinimize)

    # 결정 변수: 각 제품 구매량(그람)
    purchase_qty = {}
    for p in products:
        purchase_qty[p['product_name']] = pulp.LpVariable(f"qty_{p['product_name']}", lowBound=0, cat='Continuous')

    # 목표 함수: 총 비용 최소화
    prob += pulp.lpSum([purchase_qty[p['product_name']] * p['unit_price'] / p['unit_g'] for p in products])

    # 제약: 영양소별 최소 섭취량
    prob += pulp.lpSum([purchase_qty[p['product_name']] * p['protein_per_100g'] / 100 for p in products]) >= protein_goal
    prob += pulp.lpSum([purchase_qty[p['product_name']] * p['carbs_per_100g'] / 100 for p in products]) >= carbs_goal
    prob += pulp.lpSum([purchase_qty[p['product_name']] * p['fat_per_100g'] / 100 for p in products]) >= fat_goal
    prob += pulp.lpSum([purchase_qty[p['product_name']] * p['unit_price'] / p['unit_g'] for p in products]) <= budget

    prob.solve()

    if pulp.LpStatus[prob.status] != 'Optimal':
        return None

    result = {}
    for p in products:
        qty = purchase_qty[p['product_name']].varValue
        if qty is not None and qty > 0:
            result[p['product_name']] = qty
    return result

if __name__ == "__main__":
    budget = 30000  # 예산
    protein_goal = 150  # 단백질 목표(g)
    carbs_goal = 200    # 탄수화물 목표(g)
    fat_goal = 60       # 지방 목표(g)

    res = optimize_diet(budget, protein_goal, carbs_goal, fat_goal)
    if res:
        print("추천 구매량:")
        for name, qty in res.items():
            print(f"{name}: {qty:.2f} g")
    else:
        print("최적화 실패: 조건을 만족하는 해를 찾을 수 없습니다.")