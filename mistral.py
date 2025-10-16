import base64
import json
import re
from mistralai import Mistral
import sys
import logging
from datetime import date
import io

# IMPORTANT : Forcer l'encodage UTF-8 pour stdout
sys.stdout = io.TextIOWrapper(sys.stdout.buffer, encoding='utf-8')

# Configure logging
logging.basicConfig(level=logging.INFO, format='%(asctime)s - %(levelname)s - %(message)s')

if len(sys.argv) != 2:
    logging.error("Usage: python mistral.py fichier")
    print(json.dumps({"error": "Usage: python mistral.py fichier"}))
    sys.exit(1)

file_path = sys.argv[1]
logging.info(f"Processing file: {file_path}")

try:
    with open(file_path, "rb") as f:
        file_bytes = f.read()
except Exception as e:
    logging.error(f"Failed to read file {file_path}: {str(e)}")
    print(json.dumps({"error": f"Failed to read file: {str(e)}"}))
    sys.exit(1)

def convert_japanese_number(text):
    """Convertit les symboles japonais et cercles en chiffres"""
    if not text or not isinstance(text, str):
        return 8
    
    text = text.strip()
    
    # Symboles ㉠-㉰ (1-12)
    japanese_nums = {
        '㉠': 1, '㉡': 2, '㉢': 3, '㉣': 4, '㉤': 5, '㉥': 6,
        '㉦': 7, '㉧': 8, '㉨': 9, '㉩': 10, '㉪': 11, '㉫': 12
    }
    
    # Cercles = 0
    if text in ['○', 'O', 'o', 'Ｏ', '０', '0']:
        return 0
    
    # Si c'est un symbole japonais
    if text in japanese_nums:
        return japanese_nums[text]
    
    # Si c'est déjà un chiffre
    if text.isdigit():
        return int(text)
    
    # Valeur par défaut
    logging.warning(f"Unknown number format: {text}, defaulting to 8")
    return 8

try:
    b64 = base64.b64encode(file_bytes).decode("utf-8")
    client = Mistral(api_key="cJOc5202slTuFKTV5MUE1NgrCOzb8TAp")
    
    # Première tentative : OCR standard
    resp = client.ocr.process(
        model="mistral-ocr-latest",
        document={
            "type": "document_url",
            "document_url": f"data:application/pdf;base64,{b64}"
        },
        include_image_base64=False,
    )
    
    full_text = "\n".join([page.markdown for page in resp.pages])
    logging.info(f"OCR full text extracted ({len(full_text)} chars)")
    
    # Si le texte est trop court, essayer avec vision API
    if len(full_text) < 200 or "![img-" in full_text:
        logging.warning("OCR returned insufficient data, trying with vision API")
        
        # Utiliser l'API de chat avec vision pour extraire les données
        vision_resp = client.chat.complete(
            model="pixtral-large-latest",
            messages=[
                {
                    "role": "user",
                    "content": [
                        {
                            "type": "text",
                            "text": """Analyze this work time sheet image and extract ALL rows from the table.
For each row, extract: NO, DATE, WEEK, NORMAL_HOURS, SUPP_HOURS (if present).

Rules:
- Extract EVERY numbered row (1-31)
- NORMAL_HOURS: Convert symbols: ㉧=8, ㉠=1, ㉡=2, ㉢=3, ㉣=4, ㉤=5, ㉥=6, ㉦=7, ㉨=9, ㉩=10, ㉪=11, ㉫=12
- NORMAL_HOURS: Convert circles: ○=0, O=0
- SUPP_HOURS: default to 0 if not present
- For WEEKEND/SUNDAY rows, use the value shown (often 0 or 4)

Return ONLY a JSON array of all rows like this (no other text):
[{"no": 1, "date": "9月1日", "week": "1", "normal_hours": "8", "supp_hours": "0"}, ...]"""
                        },
                        {
                            "type": "image_url",
                            "image_url": f"data:image/jpeg;base64,{b64}"
                        }
                    ]
                }
            ]
        )
        
        vision_text = vision_resp.choices[0].message.content
        logging.info(f"Vision API response: {vision_text[:200]}...")
        
        # Extraire le JSON de la réponse
        json_match = re.search(r'\[.*\]', vision_text, re.DOTALL)
        if json_match:
            rows = json.loads(json_match.group(0))
            logging.info(f"Vision API extracted {len(rows)} rows")
            
            # Extraire CIN et année du texte OCR original
            cin_match = re.search(r"CIN[:：]?\s*([A-Z0-9]+)", full_text, re.IGNORECASE)
            cin = cin_match.group(1) if cin_match else None
            
            year_match = re.search(r"\b(20\d{2})\b", full_text)
            annee = year_match.group(1) if year_match else str(date.today().year)
            
            # Normaliser les données
            normalized_rows = []
            for row in rows:
                normalized_rows.append({
                    "no": row.get("no"),
                    "date": row.get("date", ""),
                    "week": row.get("week", ""),
                    "normal_hours": str(row.get("normal_hours", "8")),
                    "supp_hours": str(row.get("supp_hours", "0")),
                    "type_heure_supp": "Matin",
                    "localisation": "",
                    "id_projet": None,
                })
            
            output = {
                "cin": cin,
                "annee": annee,
                "table": normalized_rows
            }
            
            print(json.dumps(output, ensure_ascii=False, indent=2))
            sys.exit(0)
    
except Exception as e:
    logging.error(f"OCR/Vision processing failed: {str(e)}")
    print(json.dumps({"error": f"Processing failed: {str(e)}"}))
    sys.exit(1)

# Continuer avec le parsing OCR normal si le texte est suffisant
cin_match = re.search(r"CIN[:：]?\s*([A-Z0-9]+)", full_text, re.IGNORECASE)
cin = cin_match.group(1) if cin_match else None
logging.info(f"Extracted CIN: {cin}")

year_match = re.search(r"\b(20\d{2})\b", full_text)
annee = year_match.group(1) if year_match else str(date.today().year)
logging.info(f"Extracted year: {annee}")

rows = []

# Détecter le format du tableau
has_pipe_separator = "|" in full_text
logging.info(f"Table format detected: {'pipe-separated' if has_pipe_separator else 'space-separated'}")

lines = full_text.splitlines()

for i, line in enumerate(lines):
    line = line.strip()
    if not line:
        continue
    
    # Format avec séparateur "|" (images 1, 2, 3)
    if has_pipe_separator and "|" in line:
        parts = [p.strip() for p in re.split(r"\s*\|\s*", line) if p.strip()]
        if parts and len(parts) > 0 and parts[0].isdigit():
            type_heure_supp = parts[5] if len(parts) > 5 and parts[5].strip() else "Matin"
            if type_heure_supp not in ["Matin", "Nuit"]:
                logging.warning(f"Invalid type_heure_supp '{type_heure_supp}' detected, defaulting to 'Matin'")
                type_heure_supp = "Matin"

            row = {
                "no": int(parts[0]),
                "date": parts[1] if len(parts) > 1 else "",
                "week": parts[2] if len(parts) > 2 else "",
                "normal_hours": parts[3] if len(parts) > 3 else "8",
                "supp_hours": parts[4] if len(parts) > 4 else "0",
                "type_heure_supp": type_heure_supp,
                "localisation": parts[6] if len(parts) > 6 else "",
                "id_projet": parts[7] if len(parts) > 7 and parts[7].strip() else None,
            }
            rows.append(row)
            logging.info(f"Parsed row {row['no']} (pipe format)")
    
    # Format sans séparateur "|"
    elif not has_pipe_separator:
        match = re.match(r'^(\d+)\s+(9月\d+日|\d+月\d+日|20\d{2}/\d{1,2}/\d{1,2})\s+(\w+)\s+([㉠-㉰㉑-㉟○OoＯ\d]+)', line)
        if match:
            no = int(match.group(1))
            date_str = match.group(2)
            week = match.group(3)
            hours_str = match.group(4)
            
            normal_hours = convert_japanese_number(hours_str)
            
            row = {
                "no": no,
                "date": date_str,
                "week": week,
                "normal_hours": str(normal_hours),
                "supp_hours": "0",
                "type_heure_supp": "Matin",
                "localisation": "",
                "id_projet": None,
            }
            rows.append(row)
            logging.info(f"Parsed row {no} (japanese format)")
            continue
        
        parts = re.split(r'\s{2,}|\s+', line.strip())
        if len(parts) >= 4 and parts[0].isdigit():
            no = int(parts[0])
            date_str = parts[1] if len(parts) > 1 else ""
            week = parts[2] if len(parts) > 2 else ""
            hours_str = parts[3] if len(parts) > 3 else "8"
            
            normal_hours = convert_japanese_number(hours_str)
            supp_hours_str = parts[4] if len(parts) > 4 else "0"
            supp_hours = convert_japanese_number(supp_hours_str) if supp_hours_str else "0"
            
            row = {
                "no": no,
                "date": date_str,
                "week": week,
                "normal_hours": str(normal_hours),
                "supp_hours": str(supp_hours),
                "type_heure_supp": "Matin",
                "localisation": "",
                "id_projet": None,
            }
            rows.append(row)
            logging.info(f"Parsed row {no} (space format)")

output = {
    "cin": cin,
    "annee": annee,
    "table": rows
}

logging.info(f"Extraction completed: {len(rows)} rows found")
if len(rows) == 0:
    logging.warning("No data extracted! OCR might have failed to read the table structure.")

print(json.dumps(output, ensure_ascii=False, indent=2))