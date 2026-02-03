import json
import os
import mysql.connector

db_config = {
    'host': 'localhost',
    'user': 'root',
    'password': '',
    'database': 'bulkup_pantry'
}

RECIPES_FILE_PATH = os.path.join(os.path.dirname(__file__), '..', 'database', 'recipes.json')

recipe_item_aliases = {
    "白米ごはん": "ご飯",
    "卵Mサイズ10個": "卵Mサイズ10個",
    # 추가 매핑 필요시 여기에 입력
}

def cooked_rice_to_raw_rice(cooked_grams):
    return cooked_grams / 3

def get_products_map(cursor):
    rows = cursor.fetchall()
    cols = cursor.column_names
    return { row[cols.index('product_name')]: dict(zip(cols, row)) for row in rows }

def import_recipes():
    try:
        conn = mysql.connector.connect(**db_config)
        cursor = conn.cursor()
        cursor.execute("SELECT * FROM Products")
        products_map = get_products_map(cursor)

        with open(RECIPES_FILE_PATH, 'r', encoding='utf-8') as f:
            recipes = json.load(f)

        cursor.execute("SET FOREIGN_KEY_CHECKS=0;")
        cursor.execute("TRUNCATE TABLE Recipes;")
        cursor.execute("SET FOREIGN_KEY_CHECKS=1;")
        conn.commit()

        insert_sql = """
        INSERT INTO Recipes
        (recipe_id, name, description, main_category, meal_type_preference,
         servings, is_side_dish, ingredients_json, total_calories, total_protein_g,
         total_carbs_g, total_fat_g, total_cost_all_ingredients, cost_of_main_ingredients_only,
         created_at, updated_at)
        VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, NOW(), NOW())
        """

        for recipe in recipes:
            ingredients_detail = []
            skip = False
            total_calories = 0
            total_protein = 0
            total_carbs = 0
            total_fat = 0
            total_cost_all = 0
            cost_main_only = 0

            for ing in recipe['ingredients']:
                prod_name = recipe_item_aliases.get(ing['item_name'], ing['item_name'])
                prod = products_map.get(prod_name)

                if not prod:
                    print(f"'{ing['item_name']}' 제품 미등록, '{recipe['name']}' 건너뜀")
                    skip = True
                    break

                qty = ing['quantity_g']

                if ing['item_name'] == "白米ごはん" or ing['item_name'] == "ご飯":
                    qty = cooked_rice_to_raw_rice(qty)

                cal = prod['calories_per_100g'] * qty / 100
                pro = prod['protein_per_100g'] * qty / 100
                carb = prod['carbs_per_100g'] * qty / 100
                fat = prod['fat_per_100g'] * qty / 100
                cost = (prod['unit_price'] * qty / prod['unit_g']) if prod['unit_g'] > 0 else 0

                total_calories += cal
                total_protein += pro
                total_carbs += carb
                total_fat += fat
                total_cost_all += cost

                food_cat = prod.get('food_category', '')
                if food_cat not in ["rice_product", "condiment_product", "oil_product", "protein_powder_product"]:
                    cost_main_only += cost

                ingredients_detail.append({
                    "item": ing['item_name'],
                    "item_full_name": prod['product_name'],
                    "quantity_g": qty,
                    "calories": round(cal, 1),
                    "protein_g": round(pro, 1),
                    "carbs_g": round(carb, 1),
                    "fat_g": round(fat, 1),
                    "cost": round(cost, 0),
                    "food_category": food_cat
                })

            if skip:
                continue

            import json
            ingredient_json_str = json.dumps(ingredients_detail, ensure_ascii=False)
            meal_type_json_str = json.dumps(recipe.get('meal_type_preference', []), ensure_ascii=False)

            cursor.execute(insert_sql, (
                recipe['recipe_id'],
                recipe['name'],
                recipe.get('description', ''),
                recipe.get('main_category', ''),
                meal_type_json_str,
                recipe.get('servings',1),
                recipe.get('is_side_dish', False),
                ingredient_json_str,
                round(total_calories,1),
                round(total_protein,1),
                round(total_carbs,1),
                round(total_fat,1),
                round(total_cost_all,0),
                round(cost_main_only,0)
            ))
        conn.commit()
        print(f"{len(recipes)}개의 레시피 DB 삽입 완료")
    except Exception as e:
        print(f"오류: {e}")
    finally:
        if conn.is_connected():
            cursor.close()
            conn.close()

if __name__ == '__main__':
    import_recipes()