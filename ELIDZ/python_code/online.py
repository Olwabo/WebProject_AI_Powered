import requests
from bs4 import BeautifulSoup
import mysql.connector
import time
import random

# ------------------ CONFIG ------------------ #
BASE_URL = "https://examplefunders.com/funders?page={}"  # Replace with your funder site
TOTAL_PAGES = 5  # Total pages to scrape
HEADERS = {
    "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64)"
}

# MySQL connection
DB_CONFIG = {
    "host": "localhost",
    "user": "root",
    "password": "",
    "database": "SMME"
}

# ------------------ FUNCTIONS ------------------ #
def scrape_funder_page(url):
    """Scrape a single page and return a list of funders"""
    funders = []
    try:
        resp = requests.get(url, headers=HEADERS, timeout=10)
        if resp.status_code != 200:
            print(f"Failed to fetch {url}")
            return []

        soup = BeautifulSoup(resp.text, "html.parser")
        cards = soup.find_all("div", class_="funder-card")  # adjust selector

        for card in cards:
            name_tag = card.find("h2", class_="funder-name")
            if not name_tag:
                continue
            name = name_tag.get_text(strip=True)

            min_funding = card.find("span", class_="min-funding")
            max_funding = card.find("span", class_="max-funding")
            description = card.find("p", class_="description")
            business_types = card.find("div", class_="business-types")
            provinces = card.find("div", class_="provinces")
            required_docs = card.find("div", class_="required-docs")

            funder = {
                "name": name,
                "min_funding": float(min_funding.get_text(strip=True).replace("R","").replace(",","")) if min_funding else 0,
                "max_funding": float(max_funding.get_text(strip=True).replace("R","").replace(",","")) if max_funding else 0,
                "description": description.get_text(strip=True) if description else "",
                "allowed_business_types": [bt.strip() for bt in business_types.get_text(",").split(",")] if business_types else [],
                "allowed_provinces": [p.strip() for p in provinces.get_text(",").split(",")] if provinces else [],
                "required_documents": [d.strip() for d in required_docs.get_text(",").split(",")] if required_docs else []
            }

            funders.append(funder)
    except Exception as e:
        print(f"Error scraping {url}: {e}")

    return funders

def insert_update_funder(cursor, funder):
    """Insert or update a funder in MySQL"""
    sql = """
    INSERT INTO funders 
        (name, min_funding, max_funding, allowed_business_types, allowed_provinces, min_revenue, required_documents, description)
    VALUES (%s,%s,%s,%s,%s,%s,%s,%s)
    ON DUPLICATE KEY UPDATE
        min_funding=VALUES(min_funding),
        max_funding=VALUES(max_funding),
        allowed_business_types=VALUES(allowed_business_types),
        allowed_provinces=VALUES(allowed_provinces),
        required_documents=VALUES(required_documents),
        description=VALUES(description)
    """
    values = (
        funder['name'],
        funder['min_funding'],
        funder['max_funding'],
        ",".join(funder['allowed_business_types']),
        ",".join(funder['allowed_provinces']),
        0,  # min_revenue not scraped here; set 0 or scrape if available
        ",".join(funder['required_documents']),
        funder['description']
    )
    cursor.execute(sql, values)

# ------------------ MAIN ------------------ #
def main():
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        cursor = conn.cursor()
    except mysql.connector.Error as e:
        print(f"❌ MySQL connection error: {e}")
        return

    total_inserted = 0

    for page in range(1, TOTAL_PAGES + 1):
        url = BASE_URL.format(page)
        print(f"Scraping page {page}: {url}")
        funders = scrape_funder_page(url)
        for f in funders:
            try:
                insert_update_funder(cursor, f)
                total_inserted += 1
            except Exception as e:
                print(f"DB insert error for {f['name']}: {e}")

        conn.commit()
        time.sleep(random.uniform(1,3))  # polite delay

    cursor.close()
    conn.close()
    print(f"✅ Scraping completed. Total funders inserted/updated: {total_inserted}")

if __name__ == "__main__":
    main()
