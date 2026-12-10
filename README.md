# Smart-Integrity — AI-Powered Academic Plagiarism & Synthetic Text Detection Portal

**Institution:** City Pride College, Department of Computer Application (MIHAN, Hingna Road, Nagpur-441110)  
**University:** Rashtrasant Tukadoji Maharaj Nagpur University, Nagpur (BCA-III, Academic Year 2026-27)  
**Developer:** Harshika Guhe | **Guide:** Prof. Bhagyesh Malkan

---

## Architecture (Matches Project Synopsis)

1. **Web Frontend & Session Portal (`public/`, `includes/`)** — PHP 8.3 + Tailwind CSS + PDO
2. **Python NLP Microservice (`nlp_service/`)** — Flask REST API on `http://127.0.0.1:5000`
   - **Module 3 (Semantic Plagiarism):** `TfidfVectorizer` + `cosine_similarity` against past/peer institutional submissions
   - **Module 4 (Synthetic AI Detection):** Statistical Perplexity & Sentence-Length Burstiness Variance ($\sigma^2$)
3. **Database (`database/`)** — `academic_integrity_db` schema for MySQL 8.0 (`schema_mysql.sql`) with automatic local SQLite fallback (`storage/academic_integrity.sqlite`) when MySQL credentials are not yet configured in `.env`.

---

## How to Launch Live

Run the one-click PowerShell launcher from the project root:

```powershell
powershell -ExecutionPolicy Bypass -File .\start_portal.ps1
```

Then open **http://127.0.0.1:8000** in your browser.

---

## Demo Accounts (Password: `Password@123`)

| Role | Name | Email | What to Show Teachers |
|---|---|---|---|
| **Faculty** | Prof. Bhagyesh Malkan | `malkan@citypride.edu` | Dashboard KPIs, Green/Yellow/Red Risk Indicators, Dual-Panel Yellow/Red Highlight Viewer, Marks Entry, Live Quick Analyzer |
| **Student** | Harshika Guhe | `harshika@citypride.edu` | Upload `.pdf` or `.txt` into `BCA-301` (ready-made demo files are in `tests/sample_docs/`), track marks & remarks |

### Connecting to Local MySQL 8.0 (`academic_integrity_db`)
To switch from portable SQLite mode to your installed MySQL 8.0 server:
1. Edit `.env`, set `DB_DRIVER=mysql`, and enter your `DB_PASS=...`.
2. Reload the portal — `includes/db.php` automatically creates `academic_integrity_db`, applies `database/schema_mysql.sql`, and seeds demo data.
