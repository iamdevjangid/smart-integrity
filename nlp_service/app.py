"""
Smart-Integrity Python Flask NLP Microservice (Port 5000)
Provides REST API endpoints consumed by the PHP Web Application via cURL.
"""

from __future__ import annotations

import os
import tempfile
from flask import Flask, jsonify, request
from flask_cors import CORS

from analyzer import analyze_document, extract_text_from_file

app = Flask(__name__)
CORS(app)


@app.get("/health")
def health():
    return jsonify({
        "status": "ok",
        "service": "Smart-Integrity NLP Microservice",
        "engines": ["TF-IDF Cosine Similarity", "Perplexity & Burstiness AI Detector"],
    })


@app.post("/api/extract")
def api_extract():
    """Extract text from an uploaded file or a local file_path."""
    try:
        if "file" in request.files:
            uploaded = request.files["file"]
            if not uploaded.filename:
                return jsonify({"error": "Empty filename"}), 400
            suffix = os.path.splitext(uploaded.filename)[1].lower()
            if suffix not in (".pdf", ".txt"):
                return jsonify({"error": "Unsupported file type. Upload .pdf or .txt"}), 400
            with tempfile.NamedTemporaryFile(delete=False, suffix=suffix) as tmp:
                uploaded.save(tmp.name)
                tmp_path = tmp.name
            try:
                result = extract_text_from_file(tmp_path)
            finally:
                if os.path.exists(tmp_path):
                    os.remove(tmp_path)
            return jsonify(result)

        payload = request.get_json(silent=True) or {}
        file_path = payload.get("file_path", "")
        if not file_path:
            return jsonify({"error": "Missing file or file_path"}), 400
        result = extract_text_from_file(file_path)
        return jsonify(result)
    except ValueError as exc:
        return jsonify({"error": str(exc)}), 400
    except Exception as exc:
        return jsonify({"error": f"Extraction failed: {exc}"}), 500


@app.post("/api/analyze")
def api_analyze():
    """
    Analyze submitted text for semantic plagiarism against institutional corpus
    and synthetic AI text probability.
    """
    payload = request.get_json(silent=True)
    if not payload or not isinstance(payload, dict):
        return jsonify({"error": "JSON body is required"}), 400

    text = str(payload.get("text", "")).strip()
    if not text:
        return jsonify({"error": "Submitted text is empty"}), 400

    corpus = payload.get("corpus", [])
    if not isinstance(corpus, list):
        corpus = []

    result = analyze_document(text, corpus)
    return jsonify(result)


if __name__ == "__main__":
    port = int(os.environ.get("NLP_PORT", "5000"))
    app.run(host="127.0.0.1", port=port, debug=False)
