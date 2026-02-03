import csv
import os
import mysql.connector
import math

db_config = {
    'host': 'localhost',
    'user': 'root',
    'password': '',
    'database': 'bulkup_pantry'
}

CSV_FILE_PATH = os.path.join(os.path.dirname(__file__), '..', 'database', 'products_sample.csv')

def safe_float(val):
    try:
        f = float(val)
        if math.isnan(f):
            return 0.0
        return f
    except:
        return 0.0

def safe_strip(val):
    if val is None:
        return ''
    return val.strip()

def import_products():
    products = []
    seen = set()
    try:
        with open(CSV_FILE_PATH, newline='', encoding='utf-8') as csvfile:
            reader = csv.DictReader(csvfile)
            for row in reader:
                product_name = safe_strip(row.get('product_name'))
                if product_name in seen:
                    continue
                seen.add(product_name)
                product = {
                    'product_name': product_name,
                    'protein_per_100g': safe_float(row.get('protein_per_unit_g')),
                    'carbs_per_100g': safe_float(row.get('carbs_per_unit_g')),
                    'fat_per_100g': safe_float(row.get('fat_per_unit_g')),
                    'calories_per_100g': safe_float(row.get('calories_per_unit_g')),
                    'unit_price': safe_float(row.get('price_yen')),
                    'unit_type': safe_strip(row.get('unit_type')),
                    'unit_g': safe_float(row.get('unit_g')),
                    'perishable_score': int(safe_float(row.get('perishable_score'))) if safe_float(row.get('perishable_score')) > 0 else 1
                }
                products.append(product)
    except FileNotFoundError:
        print(f"CSV 파일을 찾을 수 없습니다: {CSV_FILE_PATH}")
        return
    except Exception as e:
        print(f"CSV 읽기 오류: {e}")
        return

    try:
        conn = mysql.connector.connect(**db_config)
        cursor = conn.cursor()
        cursor.execute("TRUNCATE TABLE Products;")
        conn.commit()

        insert_sql = """
            INSERT INTO Products
            (product_name, protein_per_100g, carbs_per_100g, fat_per_100g, calories_per_100g,
             unit_price, unit_type, unit_g, perishable_score)
            VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s)
        """
        for p in products:
            cursor.execute(insert_sql, (
                p['product_name'], p['protein_per_100g'], p['carbs_per_100g'], p['fat_per_100g'],
                p['calories_per_100g'], p['unit_price'], p['unit_type'], p['unit_g'], p['perishable_score']
            ))
        conn.commit()
        print(f"'{CSV_FILE_PATH}'에서 {len(products)}개의 제품 등록 완료")
    except mysql.connector.Error as err:
        print(f"DB 오류: {err}")
    finally:
        if conn.is_connected():
            cursor.close()
            conn.close()

if __name__ == '__main__':
    import_products()