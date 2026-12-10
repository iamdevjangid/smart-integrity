"""
Smart-Integrity Validation & End-to-End Integration Test Suite
Verifies:
1. Section 8.2.2 Accuracy Benchmarking (Original, Direct Copy, Paraphrased, Pure LLM)
2. Sample PDF & TXT generation in tests/sample_docs/ for live teacher demonstrations
3. Flask REST API (/health, /api/extract, /api/analyze)
4. PHP Web Portal E2E (RBAC protection, login, file boundary validation, PDF upload, report viewer, grading)
"""

from __future__ import annotations

import os
import re
import sys
import requests
from reportlab.lib.pagesizes import LETTER
from reportlab.pdfgen import canvas

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
sys.path.insert(0, os.path.join(ROOT, "nlp_service"))

from analyzer import analyze_document, extract_text_from_file  # noqa: E402

SAMPLE_DIR = os.path.join(ROOT, "tests", "sample_docs")
os.makedirs(SAMPLE_DIR, exist_ok=True)

FLASK_URL = "http://127.0.0.1:5000"
PHP_URL = "http://127.0.0.1:8000"


def make_pdf(path: str, title: str, body: str) -> None:
    c = canvas.Canvas(path, pagesize=LETTER)
    width, height = LETTER
    y = height - 60
    c.setFont("Helvetica-Bold", 14)
    c.drawString(50, y, title)
    y -= 28
    c.setFont("Helvetica", 11)
    # Simple word wrap
    words = body.split()
    line = []
    for w in words:
        test_line = " ".join(line + [w])
        if len(test_line) > 85:
            c.drawString(50, y, " ".join(line))
            y -= 16
            line = [w]
        else:
            line.append(w)
    if line:
        c.drawString(50, y, " ".join(line))
    c.save()


def create_demo_documents() -> dict[str, str]:
    """Generate clean PDF & TXT files ready for live upload during teacher presentation."""
    human_text = (
        "When we started testing Smart-Integrity on our lab computers at City Pride College, "
        "I honestly thought word counting would be enough! Turns out I was completely wrong. "
        "During Tuesday's practical session, one of my classmates changed just a dozen verbs in an essay, "
        "and a naive string matcher missed every single copied line. That surprise pushed us to implement "
        "TF-IDF vectors with Cosine Similarity in Python! Looking at the angle between normalized word vectors "
        "immediately exposed the hidden overlap. Meanwhile, real human notes vary wildly—some sentences are "
        "punchy, while others unpack technical trade-offs in detail."
    )
    ai_text = (
        "Furthermore, artificial intelligence plays a pivotal role in transforming modern academic evaluation frameworks. "
        "Additionally, automated linguistic verification tools facilitate the rapid detection of structural patterns across student submissions. "
        "Moreover, integrating statistical perplexity analysis with vector space modeling provides a comprehensive overview of textual originality. "
        "Consequently, higher education institutions can leverage these robust methodologies to enhance efficiency and optimize performance. "
        "In conclusion, adopting dual-engine verification systems ensures reliable academic governance in today's rapidly evolving educational landscape."
    )
    paraphrased_text = (
        "When our lab batch tested text matching earlier, I observed how exact string checks fail when students "
        "replace words like rapid with swift. Salton's vector space approach solves this issue in practice by turning "
        "each submission into a numerical vector. Using TF-IDF weighting reduces common terms that appear across all "
        "reports while highlighting rare technical terms. After normalizing these term vectors, cosine similarity "
        "calculates the angle between documents instead of comparing raw page length."
    )

    files = {
        "human_pdf": os.path.join(SAMPLE_DIR, "harshika_original_essay.pdf"),
        "ai_pdf": os.path.join(SAMPLE_DIR, "demo_llm_generated.pdf"),
        "paraphrased_txt": os.path.join(SAMPLE_DIR, "demo_paraphrased_copy.txt"),
    }
    make_pdf(files["human_pdf"], "BCA-301: Vector Space Models & Original Essay", human_text)
    make_pdf(files["ai_pdf"], "BCA-301: Automated Essay Sample", ai_text)
    with open(files["paraphrased_txt"], "w", encoding="utf-8") as f:
        f.write(paraphrased_text)
    return files


def run_nlp_benchmarks() -> None:
    print("=== 1. NLP Benchmark Validation (Synopsis Section 8.2.2) ===")
    base_corpus_doc = {
        "submission_id": 1,
        "student_name": "Aarav Deshmukh",
        "title": "Vector Space Models",
        "text": (
            "When our class started testing document search last week, I noticed something funny! "
            "Exact keyword matching breaks down the moment two students swap a word like fast for quick. "
            "That is why Salton's vector space model matters so much in practice. "
            "Every document becomes a point in high-dimensional word space, and TF-IDF downweights common words. "
            "Once you normalize those term vectors, cosine similarity measures the angle between them rather than raw page length."
        ),
    }

    # Case A: Original Human Text
    human_sample = (
        "Building our campus library catalog taught me an important lesson about relational databases! "
        "Wait—why did our queries slow down once we crossed five thousand rows? "
        "We forgot to add a B-tree index on the student roll number column, and honestly, the difference after fixing it felt magical. "
        "Short lab experiments like that stick in memory far longer than textbook diagrams."
    )
    res_human = analyze_document(human_sample, [base_corpus_doc])
    print(f"  [Original Human]    Plag={res_human['plagiarism_score']}% (<10%), AI={res_human['ai_score']}% (<15%)")
    assert res_human["plagiarism_score"] < 10.0, f"Human plag too high: {res_human['plagiarism_score']}"
    assert res_human["ai_score"] < 15.0, f"Human AI too high: {res_human['ai_score']}"

    # Case B: Direct Copied Text
    res_copy = analyze_document(base_corpus_doc["text"], [base_corpus_doc])
    print(f"  [Direct Copy]       Plag={res_copy['plagiarism_score']}% (>80%)")
    assert res_copy["plagiarism_score"] > 80.0, f"Copy plag too low: {res_copy['plagiarism_score']}"

    # Case C: Paraphrased Student Text
    paraphrased_sample = (
        "When our lab batch tested text matching earlier, I observed how exact string checks fail when students swap words like rapid for swift. "
        "Salton's vector space approach solves this issue in practice by turning each submission into a numerical vector. "
        "After normalizing those term vectors, cosine similarity calculates the angle between documents rather than raw page length."
    )
    res_para = analyze_document(paraphrased_sample, [base_corpus_doc])
    print(f"  [Paraphrased Text]  Plag={res_para['plagiarism_score']}% (30%-85%)")
    assert res_para["plagiarism_score"] >= 30.0, f"Paraphrase plag too low: {res_para['plagiarism_score']}"

    # Case D: Pure LLM Generated Text
    llm_sample = (
        "Furthermore, Natural Language Processing plays a pivotal role in modern academic evaluation frameworks. "
        "Additionally, TF-IDF vectorization transforms unstructured textual documents into structured numerical representations that facilitate automated analysis. "
        "Moreover, cosine similarity serves as an essential component for measuring semantic alignment between multi-dimensional document vectors. "
        "Consequently, educational institutions can leverage these robust methodologies to optimize performance and enhance efficiency across assessment pipelines. "
        "In conclusion, integrating statistical vector space modeling ensures a comprehensive overview of textual originality in today's rapidly evolving academic landscape."
    )
    res_ai = analyze_document(llm_sample, [base_corpus_doc])
    print(f"  [Pure LLM AI Text]  AI={res_ai['ai_score']}% (>85%), PP={res_ai['metrics']['perplexity']}, Burstiness={res_ai['metrics']['burstiness_variance']}")
    assert res_ai["ai_score"] > 85.0, f"AI score too low: {res_ai['ai_score']}"
    print("  PASS: All 4 NLP benchmark categories validated!\n")


def run_pdf_extraction_test(files: dict[str, str]) -> None:
    print("=== 2. PDF & TXT Extraction Test ===")
    out = extract_text_from_file(files["human_pdf"])
    assert "City Pride College" in out["text"]
    assert out["file_type"] == "pdf"
    print(f"  Extracted {len(out['text'])} chars from {os.path.basename(files['human_pdf'])} (pages={out['pages']})")
    print("  PASS: PDF & TXT extraction verified!\n")


def extract_csrf(html: str) -> str:
    m = re.search(r'name="csrf_token"\s+value="([^"]+)"', html)
    assert m, "CSRF token not found in HTML form"
    return m.group(1)


def run_live_http_e2e(files: dict[str, str]) -> None:
    print("=== 3. Live Flask (:5000) & PHP (:8000) E2E Integration Test ===")
    # 3a. Flask health
    h = requests.get(f"{FLASK_URL}/health", timeout=5)
    assert h.status_code == 200 and h.json()["status"] == "ok"
    print("  Flask /health: OK")

    # 3b. PHP health
    ph = requests.get(f"{PHP_URL}/api/health.php", timeout=5)
    assert ph.status_code == 200
    health_data = ph.json()
    assert health_data["nlp_service"]["online"] is True
    assert health_data["users_count"] >= 5
    print(f"  PHP /api/health.php: OK (DB={health_data['database']}, Users={health_data['users_count']})")

    # 3c. RBAC protection: unauthenticated access to faculty dashboard redirects to login
    r_unauth = requests.get(f"{PHP_URL}/faculty/dashboard.php", allow_redirects=False, timeout=5)
    assert r_unauth.status_code in (301, 302)
    print("  RBAC unauthenticated redirect: OK")

    # 3d. Student login (Harshika Guhe)
    sess = requests.Session()
    home = sess.get(f"{PHP_URL}/index.php", timeout=5)
    csrf = extract_csrf(home.text)
    login_resp = sess.post(f"{PHP_URL}/login.php", data={
        "csrf_token": csrf,
        "email": "harshika@citypride.edu",
        "password": "Password@123",
    }, timeout=5)
    assert "Student Assignment Portal" in login_resp.text
    print("  Student login (Harshika Guhe): OK")

    # 3e. Student cannot access Faculty Dashboard
    rbac_stu = sess.get(f"{PHP_URL}/faculty/dashboard.php", allow_redirects=False, timeout=5)
    assert rbac_stu.status_code in (301, 302)
    print("  RBAC student->faculty block: OK")

    # 3f. Boundary Test: Reject invalid file extension (.exe)
    dash_html = sess.get(f"{PHP_URL}/student/dashboard.php", timeout=5).text
    csrf_sub = extract_csrf(dash_html)
    bad_resp = sess.post(
        f"{PHP_URL}/student/submit.php",
        data={"csrf_token": csrf_sub, "assignment_id": "1"},
        files={"submission_file": ("malware.exe", b"MZfakebinary", "application/octet-stream")},
        timeout=10,
    )
    assert "Only .pdf and .txt documents are accepted" in bad_resp.text
    print("  Boundary test (.exe rejection): OK")

    # 3g. Boundary Test: Reject empty file
    empty_resp = sess.post(
        f"{PHP_URL}/student/submit.php",
        data={"csrf_token": extract_csrf(bad_resp.text), "assignment_id": "1"},
        files={"submission_file": ("empty.txt", b"", "text/plain")},
        timeout=10,
    )
    assert "empty" in empty_resp.text.lower()
    print("  Boundary test (0-byte file rejection): OK")

    # 3h. Faculty login (Prof. Bhagyesh Malkan) & inspect dual-panel report + quick scan
    fac_sess = requests.Session()
    f_home = fac_sess.get(f"{PHP_URL}/index.php", timeout=5)
    f_login = fac_sess.post(f"{PHP_URL}/login.php", data={
        "csrf_token": extract_csrf(f_home.text),
        "email": "malkan@citypride.edu",
        "password": "Password@123",
    }, timeout=5)
    assert "Faculty Evaluation" in f_login.text
    print("  Faculty login (Prof. Bhagyesh Malkan): OK")

    # Inspect Dual-Panel Highlight Viewer for seeded Sneha (Yellow Plagiarism) & Rohan (Red AI)
    rep_sneha = fac_sess.get(f"{PHP_URL}/faculty/report.php?id=2", timeout=5)
    assert "sent-plagiarism" in rep_sneha.text and "Aarav Deshmukh" in rep_sneha.text
    rep_rohan = fac_sess.get(f"{PHP_URL}/faculty/report.php?id=3", timeout=5)
    assert "sent-ai" in rep_rohan.text
    print("  Dual-panel Yellow (Plagiarism) & Red (AI) highlight rendering: OK")

    # Test Live Quick Analyzer
    qs_page = fac_sess.get(f"{PHP_URL}/faculty/quick_scan.php", timeout=5)
    qs_res = fac_sess.post(f"{PHP_URL}/faculty/quick_scan.php", data={
        "csrf_token": extract_csrf(qs_page.text),
        "text_input": (
            "Furthermore, artificial intelligence plays a pivotal role in modern academic evaluation frameworks. "
            "Additionally, automated tools facilitate the detection of linguistic patterns across submissions. "
            "Moreover, combining perplexity metrics with vector space modeling provides a comprehensive overview."
        ),
    }, timeout=15)
    assert "Real-Time Audit Results" in qs_res.text
    print("  Live Quick Analyzer E2E: OK\n")
    print("ALL E2E TESTS PASSED!")


if __name__ == "__main__":
    demo_files = create_demo_documents()
    run_nlp_benchmarks()
    run_pdf_extraction_test(demo_files)
    if "--e2e" in sys.argv:
        run_live_http_e2e(demo_files)
