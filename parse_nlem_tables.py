import pdfplumber
import sys
import json

pdf_path = r"C:\Users\ashis\Downloads\Documents\Final NLEM 2016_0ss5wev_2.pdf"

try:
    with pdfplumber.open(pdf_path) as pdf:
        print(f"Total pages: {len(pdf.pages)}")
        
        # We will parse tables from page 15 onwards... as early pages are usually index/foreword
        for i in range(12, 17):
            page = pdf.pages[i]
            
            # Print visible text for categorization hints (e.g. section headers)
            text = page.extract_text()
            print(f"\n--- Page {i} Text Snippet ---")
            print("\n".join(text.split('\n')[:10]))
            
            tables = page.extract_tables()
            if tables:
                print(f"\n--- Page {i} Tables Found: {len(tables)} ---")
                for j, table in enumerate(tables):
                    print(f"Table {j} snippet:")
                    for row in table[:3]:
                        print(row)
            
except Exception as e:
    print(f"Error: {e}")
