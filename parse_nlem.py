import sys
import os
try:
    from PyPDF2 import PdfReader
except ImportError:
    print("PyPDF2 not installed")
    sys.exit(1)

pdf_path = r"C:\Users\ashis\Downloads\Documents\Final NLEM 2016_0ss5wev_2.pdf"

if not os.path.exists(pdf_path):
    print(f"File not found: {pdf_path}")
    sys.exit(1)

try:
    reader = PdfReader(pdf_path)
    print(f"Total pages: {len(reader.pages)}")
    
    # Read the first few pages to understand the layout
    print("\n--- PAGE 1 ---")
    print(reader.pages[0].extract_text()[:500])
    
    print("\n--- PAGE 20 (Sample data page) ---")
    if len(reader.pages) > 20:
        sample_page = reader.pages[20].extract_text()
        print(sample_page[:1000])
except Exception as e:
    print(f"Error parsing PDF: {e}")
