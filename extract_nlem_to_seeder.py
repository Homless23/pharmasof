import pdfplumber
import re
import json

pdf_path = r"C:\Users\ashis\Downloads\Documents\Final NLEM 2016_0ss5wev_2.pdf"

medicines = []
current_category = "General"
current_subcategory = ""

header_num_pattern = re.compile(r'^(\d+\.?\d*)\s+([A-Z][a-z]+.*)$')

# To avoid pushing headers as medicines, we verify the row has a dosage form or strength indication
def looks_like_medicine(row):
    if len(row) < 3:
        return False
    # Column 1 should be medicine name. If it's a category header, it usually spans.
    # Column 2/3 often contain "tablet", "capsule", "mg", "ml", "syrup"
    text = " ".join([str(c).lower() for c in row if c])
    keywords = ['tablet', 'capsule', 'syrup', 'injection', 'mg', 'ml', 'ampoule', 'solution', 'cream', 'ointment', 'drops']
    return any(kw in text for kw in keywords)

try:
    with pdfplumber.open(pdf_path) as pdf:
        for i in range(12, 33):
            page = pdf.pages[i]
            
            # Use text to find headers
            lines = page.extract_text().split("\n")
            for line in lines:
                match = header_num_pattern.match(line.strip())
                if match:
                    current_subcategory = line.strip()
            
            tables = page.extract_tables()
            if tables:
                for table in tables:
                    for row in table:
                        if not row or len(row) < 3:
                            continue
                        
                        # Clean cells
                        cells = [str(c).replace('\n', ' ').strip() for c in row if c]
                        
                        if len(cells) >= 3 and cells[0].isdigit() and looks_like_medicine(cells):
                            # Typical row: [SN, Medicine Name, Level of Healthcare, Route of Adm, Strength]
                            name = cells[1]
                            category = current_subcategory if current_subcategory else current_category
                            
                            # Clean up multi-line merged strings
                            name = name.split('(')[0].strip() # Get rid of salt notations
                            if len(name) < 3: # Skip empty or weird rows
                                continue
                                
                            # Find dosage form and strength (often last two columns)
                            form = cells[-2] if len(cells) > 3 else "Tablet"
                            strength = cells[-1] if len(cells) > 2 else "Standard"
                            
                            medicines.append({
                                'name': name.title(),
                                'generic_name': name,
                                'category': category[:250],
                                'dosage_form': form[:250],
                                'strength': strength[:250]
                            })

    # Prepare Seeder Stub
    seeder_code = """<?php

namespace Database\\Seeders;

use App\\Models\\Medicine;
use Illuminate\\Database\\Seeder;

class NlemMedicineSeeder extends Seeder
{
    public function run(): void
    {
        $medicines = [\n"""
        
    for idx, med in enumerate(medicines[:200]): # Load top 200 essential medicines safely
        sku = f"NLEM-{str(idx+1).zfill(4)}"
        dosage = med['dosage_form'].replace("'", "\\'")
        safe_name = med['name'].replace("'", "\\'")
        safe_generic = med['generic_name'].replace("'", "\\'")
        strength = med['strength'].replace("'", "\\'")
        
        seeder_code += f"            ['pharmacy_id' => 1, 'sku' => '{sku}', 'name' => '{safe_name}', 'generic_name' => '{safe_generic}', 'dosage_form' => '{dosage}', 'strength' => '{strength}', 'manufacturer' => 'Generic NLEM', 'reorder_level' => 20, 'is_active' => true],\n"

    seeder_code += """        ];

        foreach ($medicines as $med) {
            Medicine::query()->firstOrCreate(
                ['sku' => $med['sku']],
                $med
            );
        }
    }
}
"""

    with open(r"c:\pharmasoft\database\seeders\NlemMedicineSeeder.php", "w", encoding='utf-8') as f:
        f.write(seeder_code)
    
    print(f"Successfully extracted {len(medicines)} verified medicines and built Seeder.")

except Exception as e:
    print(f"Error: {e}")
