import mysql.connector

# Assuming XAMPP/Laragon default no-password root connection
conn = mysql.connector.connect(
    host="127.0.0.1",
    user="root",
    password="",
    database="pharma"
)

cursor = conn.cursor(dictionary=True)

# Fetch all medicines
cursor.execute("SELECT id FROM medicines")
medicines = cursor.fetchall()

batch_count = 0

for med in medicines:
    med_id = med['id']
    batch_num = f"BATCH-2027-{med_id}"
    
    # Check if batch exist
    cursor.execute("SELECT id FROM batches WHERE medicine_id = %s AND batch_number = %s", (med_id, batch_num))
    if not cursor.fetchone():
        insert_query = """
            INSERT INTO batches (
                pharmacy_id, medicine_id, batch_number, 
                quantity_received, quantity_remaining, 
                purchase_price, selling_price, 
                expiry_date, created_at, updated_at
            ) VALUES (
                1, %s, %s,
                100, 100,
                15.50, 45.00,
                '2027-12-31', NOW(), NOW()
            )
        """
        cursor.execute(insert_query, (med_id, batch_num))
        batch_count += 1
        
conn.commit()
cursor.close()
conn.close()

print(f"Successfully generated {batch_count} inventory batches with 100 units each.")
