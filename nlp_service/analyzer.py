"""
Smart-Integrity NLP Analysis Engine
Implements:
- Module 3: Semantic Plagiarism Detection (TF-IDF Vectorization + Cosine Similarity)
- Module 4: Synthetic AI Text Detection (Perplexity + Burstiness Variance)
"""

from __future__ import annotations

import math
import os
import re
from collections import Counter
from typing import Any

from PyPDF2 import PdfReader

try:
    import nltk
    _NLTK_IMPORTED = True
except Exception:
    nltk = None  # type: ignore[assignment]
    _NLTK_IMPORTED = False

try:
    from sklearn.feature_extraction.text import TfidfVectorizer
    from sklearn.metrics.pairwise import cosine_similarity
    _SKLEARN_AVAILABLE = True
except Exception:
    _SKLEARN_AVAILABLE = False


class _PureTfidfMatrix:
    """Minimal sparse-like wrapper storing L2-normalized TF-IDF dicts per document."""
    def __init__(self, vectors: list[dict[str, float]]):
        self.vectors = vectors

    def __getitem__(self, key):
        if isinstance(key, slice):
            return _PureTfidfMatrix(self.vectors[key])
        return _PureTfidfMatrix([self.vectors[key]])


class _PureTfidfVectorizer:
    """
    Pure-Python TF-IDF Vectorizer matching scikit-learn's sublinear_tf,
    smooth_idf, English stop-word filtering, n-gram (1,2), and L2 normalization.
    Used automatically if Windows App Control blocks sklearn C-extensions.
    """
    _ENGLISH_STOP = {
        "a", "about", "above", "across", "after", "afterwards", "again", "against", "all",
        "almost", "alone", "along", "already", "also", "although", "always", "am", "among",
        "an", "and", "another", "any", "anyhow", "anyone", "anything", "anyway", "anywhere",
        "are", "around", "as", "at", "be", "became", "because", "become", "becomes", "been",
        "before", "beforehand", "behind", "being", "below", "beside", "besides", "between",
        "beyond", "both", "but", "by", "can", "cannot", "could", "did", "do", "does", "done",
        "down", "due", "during", "each", "either", "else", "elsewhere", "empty", "enough",
        "etc", "even", "ever", "every", "everyone", "everything", "everywhere", "except",
        "few", "for", "from", "further", "had", "has", "have", "he", "hence", "her", "here",
        "hereafter", "hereby", "herein", "hereupon", "hers", "herself", "him", "himself",
        "his", "how", "however", "i", "ie", "if", "in", "inc", "indeed", "into", "is", "it",
        "its", "itself", "just", "keep", "last", "latter", "least", "less", "made", "many",
        "may", "me", "meanwhile", "might", "more", "moreover", "most", "mostly", "much",
        "must", "my", "myself", "name", "namely", "neither", "never", "nevertheless", "next",
        "no", "nobody", "none", "noone", "nor", "not", "nothing", "now", "nowhere", "of",
        "off", "often", "on", "once", "one", "only", "onto", "or", "other", "others",
        "otherwise", "our", "ours", "ourselves", "out", "over", "own", "part", "per",
        "perhaps", "please", "put", "rather", "re", "same", "see", "seem", "seemed",
        "seeming", "seems", "several", "she", "should", "show", "side", "since", "so",
        "some", "somehow", "someone", "something", "sometime", "sometimes", "somewhere",
        "still", "such", "take", "than", "that", "the", "their", "them", "themselves",
        "then", "thence", "there", "thereafter", "thereby", "therefore", "therein",
        "thereupon", "these", "they", "this", "those", "though", "through", "throughout",
        "thru", "thus", "to", "together", "too", "top", "toward", "towards", "under",
        "until", "up", "upon", "us", "very", "via", "was", "we", "well", "were", "what",
        "whatever", "when", "whence", "whenever", "where", "whereafter", "whereas",
        "whereby", "wherein", "whereupon", "wherever", "whether", "which", "while",
        "whither", "who", "whoever", "whole", "whom", "whose", "why", "will", "with",
        "within", "without", "would", "yet", "you", "your", "yours", "yourself", "yourselves",
    }

    def __init__(self, ngram_range=(1, 2), stop_words=None, sublinear_tf=False, min_df=1):
        self.ngram_range = ngram_range
        self.stop_words = self._ENGLISH_STOP if stop_words == "english" else set()
        self.sublinear_tf = sublinear_tf
        self.min_df = min_df

    def _extract_terms(self, doc: str) -> list[str]:
        tokens = [
            t for t in re.findall(r"(?u)\b\w\w+\b", doc.lower())
            if t not in self.stop_words
        ]
        terms: list[str] = []
        min_n, max_n = self.ngram_range
        for n in range(min_n, max_n + 1):
            if n == 1:
                terms.extend(tokens)
            else:
                for i in range(len(tokens) - n + 1):
                    terms.append(" ".join(tokens[i : i + n]))
        return terms

    def fit_transform(self, raw_documents: list[str]) -> _PureTfidfMatrix:
        n_docs = len(raw_documents)
        doc_tfs = [Counter(self._extract_terms(d)) for d in raw_documents]
        df: Counter[str] = Counter()
        for counts in doc_tfs:
            for term in counts:
                df[term] += 1

        idf = {
            term: math.log((1.0 + n_docs) / (1.0 + freq)) + 1.0
            for term, freq in df.items()
            if freq >= self.min_df
        }

        vectors: list[dict[str, float]] = []
        for counts in doc_tfs:
            vec: dict[str, float] = {}
            norm_sq = 0.0
            for term, tf in counts.items():
                if term not in idf:
                    continue
                tf_weight = (1.0 + math.log(tf)) if self.sublinear_tf else float(tf)
                val = tf_weight * idf[term]
                vec[term] = val
                norm_sq += val * val
            norm = math.sqrt(norm_sq)
            if norm > 0:
                for term in vec:
                    vec[term] /= norm
            vectors.append(vec)
        return _PureTfidfMatrix(vectors)


class _Matrix2D:
    """2D matrix wrapper supporting both mat[i][j] and numpy-style mat[i, j] indexing."""
    def __init__(self, rows: list[list[float]]):
        self._rows = rows

    def __getitem__(self, key):
        if isinstance(key, tuple):
            r, c = key
            return self._rows[r][c]
        return self._rows[key]


def _pure_cosine_similarity(mat_a: _PureTfidfMatrix, mat_b: _PureTfidfMatrix) -> _Matrix2D:
    out: list[list[float]] = []
    for va in mat_a.vectors:
        row: list[float] = []
        for vb in mat_b.vectors:
            if len(va) > len(vb):
                va_small, vb_large = vb, va
            else:
                va_small, vb_large = va, vb
            dot = sum(val * vb_large.get(term, 0.0) for term, val in va_small.items())
            row.append(min(1.0, max(0.0, dot)))
        out.append(row)
    return _Matrix2D(out)


if not _SKLEARN_AVAILABLE:
    TfidfVectorizer = _PureTfidfVectorizer  # type: ignore[assignment]

    def cosine_similarity(mat_a, mat_b):  # type: ignore[misc]
        return _pure_cosine_similarity(mat_a, mat_b)

# Ensure NLTK tokenizer data is available if cached, without blocking offline startup
def _ensure_nltk() -> bool:
    if not _NLTK_IMPORTED or nltk is None:
        return False
    try:
        nltk.data.find("tokenizers/punkt_tab")
        return True
    except LookupError:
        try:
            nltk.data.find("tokenizers/punkt")
            return True
        except LookupError:
            return False


_NLTK_READY = _ensure_nltk()

# Common academic/LLM high-predictability transition phrases & boilerplate stems
_LLM_DISCOURSE_MARKERS = {
    "furthermore", "moreover", "consequently", "additionally", "nevertheless",
    "nonetheless", "in conclusion", "to summarize", "in summary", "ultimately",
    "it is important to note", "it is worth noting", "plays a crucial role",
    "plays a pivotal role", "significant impact", "comprehensive overview",
    "rapidly evolving", "in today's", "multifaceted", "paramount importance",
    "foster innovation", "seamless integration", "robust framework",
    "harnessing the power", "delve into", "testament to", "landscape of",
    "on the other hand", "in light of", "by leveraging", "essential component",
    "facilitate the", "optimize performance", "enhance efficiency",
    "serves as a", "transformative potential", "holistic approach",
}

_STOPWORDS = {
    "the", "a", "an", "and", "or", "but", "if", "while", "of", "to", "in",
    "on", "for", "with", "by", "at", "from", "as", "is", "are", "was", "were",
    "be", "been", "being", "have", "has", "had", "do", "does", "did", "will",
    "would", "could", "should", "may", "might", "can", "this", "that", "these",
    "those", "it", "its", "they", "their", "them", "we", "our", "you", "your",
    "which", "who", "whom", "whose", "what", "when", "where", "why", "how",
    "not", "no", "nor", "so", "than", "too", "very", "just", "also", "into",
}

# Lightweight synonym/paraphrase canonicalization map for semantic matching boost
_SYNONYM_CANONICAL = {
    "utilize": "use", "utilizes": "use", "utilized": "use", "utilizing": "use",
    "employ": "use", "employs": "use", "employed": "use", "leverage": "use",
    "leverages": "use", "leveraging": "use",
    "construct": "build", "constructs": "build", "constructed": "build",
    "develop": "build", "develops": "build", "developed": "build", "create": "build",
    "creates": "build", "created": "build", "engineer": "build", "engineered": "build",
    "examine": "analyze", "examines": "analyze", "examined": "analyze",
    "evaluate": "analyze", "evaluates": "analyze", "evaluated": "analyze",
    "assess": "analyze", "assesses": "analyze", "assessed": "analyze",
    "inspect": "analyze", "inspects": "analyze",
    "detect": "identify", "detects": "identify", "detected": "identify",
    "recognize": "identify", "recognizes": "identify", "spot": "identify",
    "determine": "identify", "determines": "identify",
    "substantial": "large", "significant": "large", "considerable": "large",
    "extensive": "large", "massive": "large",
    "rapid": "fast", "swift": "fast", "quick": "fast", "instant": "fast",
    "automated": "automatic", "automates": "automatic", "automatically": "automatic",
    "pupils": "student", "students": "student", "learners": "student", "learner": "student",
    "teachers": "faculty", "instructors": "faculty", "professors": "faculty", "educators": "faculty",
    "assignments": "submission", "submissions": "submission", "essays": "submission",
    "papers": "submission", "documents": "submission", "reports": "submission",
    "synthetic": "artificial", "machine-generated": "artificial", "ai-generated": "artificial",
    "generated": "produced", "synthesized": "produced", "created": "produced",
    "similarity": "matching", "resemblance": "matching", "overlap": "matching",
    "dishonesty": "plagiarism", "copying": "plagiarism", "cheating": "plagiarism",
    "accuracy": "precision", "reliability": "precision", "exactness": "precision",
    "enhance": "improve", "enhances": "improve", "enhanced": "improve",
    "boost": "improve", "strengthen": "improve", "upgrade": "improve",
    "safeguard": "protect", "secures": "protect", "secure": "protect", "protects": "protect",
    "store": "save", "stores": "save", "stored": "save", "retain": "save", "archive": "save",
    "crucial": "important", "vital": "important", "essential": "important", "critical": "important",
    "conventional": "traditional", "legacy": "traditional", "older": "traditional",
    "modern": "contemporary", "recent": "contemporary", "current": "contemporary",
    "technique": "method", "techniques": "method", "approach": "method",
    "approaches": "method", "strategy": "method", "algorithm": "method", "algorithms": "method",
    "architecture": "structure", "framework": "structure", "design": "structure",
    "interface": "portal", "platform": "portal", "application": "portal", "system": "portal",
    "observed": "notice", "noticed": "notice", "notice": "notice", "spotted": "notice",
    "replace": "swap", "replaces": "swap", "replaced": "swap", "swapped": "swap", "exchange": "swap",
    "calculate": "measure", "calculates": "measure", "calculated": "measure", "compute": "measure",
    "computes": "measure", "measures": "measure", "measured": "measure",
    "numerical": "vector", "numeric": "vector", "mathematical": "vector",
    "normalize": "normal", "normalizes": "normal", "normalized": "normal", "normalizing": "normal",
    "compare": "compare", "compares": "compare", "comparing": "compare", "compared": "compare",
    "rather": "instead", "instead": "instead",
    "fail": "break", "fails": "break", "failed": "break", "breaks": "break",
    "issue": "problem", "matter": "problem", "matters": "problem", "problem": "problem",
    "checks": "match", "check": "match", "matching": "match", "matches": "match",
    "practice": "practice", "practical": "practice",
    "length": "size", "raw": "total", "page": "document",
    "term": "word", "terms": "word", "words": "word", "keyword": "word", "keywords": "word",
}


def extract_text_from_file(file_path: str) -> dict[str, Any]:
    """Extract clean plain text from a .pdf or .txt file."""
    if not os.path.exists(file_path):
        raise FileNotFoundError(f"File not found: {file_path}")

    ext = os.path.splitext(file_path)[1].lower()
    if ext == ".txt":
        with open(file_path, "r", encoding="utf-8", errors="replace") as f:
            raw = f.read()
        text = _normalize_whitespace(raw)
        return {"text": text, "pages": 1, "file_type": "txt"}

    if ext == ".pdf":
        reader = PdfReader(file_path)
        if reader.is_encrypted:
            try:
                reader.decrypt("")
            except Exception as exc:
                raise ValueError("Uploaded PDF is encrypted and cannot be read.") from exc
        pages_text = []
        for page in reader.pages:
            extracted = page.extract_text() or ""
            if extracted.strip():
                pages_text.append(extracted)
        text = _normalize_whitespace("\n".join(pages_text))
        return {"text": text, "pages": len(reader.pages), "file_type": "pdf"}

    raise ValueError(f"Unsupported file extension '{ext}'. Only .pdf and .txt are allowed.")


def _normalize_whitespace(text: str) -> str:
    text = text.replace("\ufeff", "").replace("\r\n", "\n").replace("\r", "\n")
    text = re.sub(r"[ \t]+", " ", text)
    text = re.sub(r"\n{3,}", "\n\n", text)
    return text.strip()


def split_sentences(text: str) -> list[str]:
    """Split text into clean sentences using NLTK or regex fallback."""
    cleaned = re.sub(r"\s+", " ", text).strip()
    if not cleaned:
        return []

    if _NLTK_READY:
        try:
            sents = [s.strip() for s in nltk.sent_tokenize(cleaned) if len(s.strip()) >= 3]
            if sents:
                return sents
        except Exception:
            pass

    # Regex fallback handling abbreviations gracefully
    raw_sents = re.split(r"(?<=[.!?])\s+(?=[A-Z0-9\"'(])", cleaned)
    sents = [s.strip() for s in raw_sents if len(s.strip()) >= 3]
    if not sents:
        return [cleaned]
    return sents


def _tokenize_words(text: str) -> list[str]:
    return re.findall(r"[a-zA-Z0-9']+", text.lower())


def _canonical_tokens(text: str) -> list[str]:
    """Normalize words, strip stopwords, and map common academic synonyms for paraphrase matching."""
    tokens = _tokenize_words(text)
    out = []
    for tok in tokens:
        if tok in _STOPWORDS or len(tok) <= 2:
            continue
        canon = _SYNONYM_CANONICAL.get(tok, tok)
        # Light suffix stripping for stemming parity
        if len(canon) > 5 and canon.endswith("ing"):
            canon = canon[:-3]
        elif len(canon) > 4 and canon.endswith("ed"):
            canon = canon[:-2]
        elif len(canon) > 4 and canon.endswith("es"):
            canon = canon[:-2]
        elif len(canon) > 3 and canon.endswith("s") and not canon.endswith("ss"):
            canon = canon[:-1]
        out.append(canon)
    return out


def _canonical_text(text: str) -> str:
    return " ".join(_canonical_tokens(text))


def compute_plagiarism(
    text: str,
    sentences: list[str],
    corpus: list[dict[str, Any]],
) -> dict[str, Any]:
    """
    Module 3: Semantic Plagiarism Detection using TF-IDF & Cosine Similarity.
    Compares both full-document vectors and sentence-level vectors against past/peer submissions.
    """
    valid_corpus = [
        doc for doc in corpus
        if isinstance(doc, dict) and str(doc.get("text", "")).strip()
    ]

    if not valid_corpus or not text.strip():
        return {
            "plagiarism_score": 0.0,
            "matched_sources": [],
            "sentence_matches": [
                {"sim": 0.0, "matched_source": None, "reason": ""}
                for _ in sentences
            ],
        }

    # 1. Document-level TF-IDF + Cosine Similarity (raw word n-grams + canonicalized semantic form)
    corpus_texts = [str(doc["text"]) for doc in valid_corpus]
    raw_docs = [text] + corpus_texts

    vec_raw = TfidfVectorizer(
        ngram_range=(1, 2),
        stop_words="english",
        sublinear_tf=True,
        min_df=1,
    )
    mat_raw = vec_raw.fit_transform(raw_docs)
    raw_sims = cosine_similarity(mat_raw[0:1], mat_raw[1:])[0]

    canon_docs = [_canonical_text(text)] + [_canonical_text(t) for t in corpus_texts]
    if all(cd.strip() for cd in canon_docs):
        vec_canon = TfidfVectorizer(ngram_range=(1, 2), sublinear_tf=True, min_df=1)
        mat_canon = vec_canon.fit_transform(canon_docs)
        canon_sims = cosine_similarity(mat_canon[0:1], mat_canon[1:])[0]
    else:
        canon_sims = raw_sims

    matched_sources = []
    for idx, doc in enumerate(valid_corpus):
        raw_s = float(raw_sims[idx])
        can_s = float(canon_sims[idx])
        sub_tokens = set(_canonical_tokens(text))
        doc_tokens = set(_canonical_tokens(corpus_texts[idx]))
        doc_jaccard = len(sub_tokens & doc_tokens) / max(1, len(sub_tokens | doc_tokens))
        # Blend exact TF-IDF similarity with canonicalized paraphrase similarity & concept overlap
        combined = min(1.0, max(raw_s, 0.35 * raw_s + 0.45 * can_s + 0.35 * doc_jaccard))
        if combined >= 0.08:
            matched_sources.append({
                "submission_id": doc.get("submission_id"),
                "student_name": doc.get("student_name", "Institutional Archive"),
                "assignment_title": doc.get("title", "Past Submission"),
                "similarity": round(combined * 100.0, 2),
                "raw_tfidf": round(raw_s * 100.0, 2),
            })

    matched_sources.sort(key=lambda item: item["similarity"], reverse=True)
    max_doc_sim = (matched_sources[0]["similarity"] / 100.0) if matched_sources else 0.0

    # 2. Sentence-level TF-IDF + semantic overlap against all corpus sentences
    corpus_sentences: list[tuple[str, str, str]] = []  # (raw_sent, canon_sent, source_label)
    for doc in valid_corpus:
        src_label = f"{doc.get('student_name', 'Peer')} ({doc.get('title', 'Archive')})"
        for cs in split_sentences(str(doc["text"])):
            if len(_tokenize_words(cs)) >= 4:
                corpus_sentences.append((cs, _canonical_text(cs), src_label))

    sentence_matches = []
    flagged_weights = []

    if corpus_sentences and sentences:
        sub_canon_sents = [_canonical_text(s) for s in sentences]
        all_raw_sents = sentences + [c[0] for c in corpus_sentences]
        all_can_sents = sub_canon_sents + [c[1] for c in corpus_sentences]

        try:
            s_vec_raw = TfidfVectorizer(ngram_range=(1, 2), stop_words="english", min_df=1)
            s_mat_raw = s_vec_raw.fit_transform(all_raw_sents)
            s_sim_raw = cosine_similarity(s_mat_raw[: len(sentences)], s_mat_raw[len(sentences) :])
        except ValueError:
            s_sim_raw = None

        try:
            s_vec_can = TfidfVectorizer(ngram_range=(1, 2), min_df=1)
            s_mat_can = s_vec_can.fit_transform(all_can_sents)
            s_sim_can = cosine_similarity(s_mat_can[: len(sentences)], s_mat_can[len(sentences) :])
        except ValueError:
            s_sim_can = None

        for i, sent in enumerate(sentences):
            sent_tokens = set(_canonical_tokens(sent))
            if len(sent_tokens) < 3:
                sentence_matches.append({"sim": 0.0, "matched_source": None, "reason": ""})
                continue

            best_sim = 0.0
            best_source = None
            for j, (_, _, src_label) in enumerate(corpus_sentences):
                r_sim = float(s_sim_raw[i, j]) if s_sim_raw is not None else 0.0
                c_sim = float(s_sim_can[i, j]) if s_sim_can is not None else 0.0
                # Jaccard overlap on canonical content words helps catch heavy paraphrasing
                c_tokens = set(corpus_sentences[j][1].split())
                jaccard = len(sent_tokens & c_tokens) / max(1, len(sent_tokens | c_tokens))
                score = min(1.0, max(r_sim, 0.40 * r_sim + 0.40 * c_sim + 0.25 * jaccard))
                if score > best_sim:
                    best_sim = score
                    best_source = src_label

            sim_pct = round(best_sim * 100.0, 1)
            is_flagged = best_sim >= 0.38
            if is_flagged:
                flagged_weights.append(best_sim)
                reason = (
                    f"Matches {best_source} ({sim_pct}% TF-IDF semantic similarity)"
                )
            else:
                reason = ""

            sentence_matches.append({
                "sim": sim_pct,
                "matched_source": best_source if is_flagged else None,
                "reason": reason,
            })
    else:
        sentence_matches = [
            {"sim": 0.0, "matched_source": None, "reason": ""}
            for _ in sentences
        ]

    # Combine document similarity & flagged sentence density cleanly
    sent_coverage = (sum(flagged_weights) / max(1, len(sentences))) if sentences else 0.0
    if max_doc_sim >= 0.78:
        overall = max(max_doc_sim * 100.0, 82.0 + 18.0 * min(1.0, sent_coverage))
    else:
        overall = (0.55 * max_doc_sim + 0.45 * sent_coverage) * 100.0

    # Dampen tiny noise (< 8%) so unrelated original texts stay cleanly below 10%
    if max_doc_sim < 0.14 and len(flagged_weights) == 0:
        overall = min(overall, 7.5)

    return {
        "plagiarism_score": round(min(100.0, max(0.0, overall)), 2),
        "matched_sources": matched_sources[:5],
        "sentence_matches": sentence_matches,
    }


def _compute_text_entropy_and_perplexity(words: list[str], text_lower: str) -> tuple[float, float]:
    """
    Compute statistical lexical predictability / Perplexity proxy.
    Lower perplexity = more uniform, predictable LLM-like word sequence distribution.
    Higher perplexity = more varied, surprising human-like phrasing.
    """
    n = len(words)
    if n < 8:
        return 75.0, 0.20

    counts = Counter(words)
    # 1. Unigram Shannon entropy
    probs = [c / n for c in counts.values()]
    unigram_entropy = -sum(p * math.log2(p) for p in probs if p > 0)

    # 2. Bigram predictability & repetition regularity
    bigrams = list(zip(words[:-1], words[1:]))
    bg_counts = Counter(bigrams)
    repeated_bigrams = sum(c - 1 for c in bg_counts.values() if c > 1)
    bigram_repeat_rate = repeated_bigrams / max(1, len(bigrams))

    # 3. Type-token ratio & hapax legomena (words appearing once)
    ttr = len(counts) / n
    hapax_ratio = sum(1 for c in counts.values() if c == 1) / max(1, len(counts))

    # 4. Discourse marker density (LLMs over-index on polished transitional phrases)
    marker_hits = sum(1 for m in _LLM_DISCOURSE_MARKERS if m in text_lower)
    marker_density = marker_hits / max(1.0, n / 100.0)

    # 5. Stopword / function-word smoothness (LLMs exhibit steady ~42-48% function word ratio)
    func_ratio = sum(1 for w in words if w in _STOPWORDS) / n

    # 6. Average word length regularity (LLMs favor steady formal vocabulary ~5.1-6.2 chars)
    avg_word_len = sum(len(w) for w in words) / n

    # Empirical Perplexity estimate mapped to [12, 160]
    # Higher hapax, higher lexical diversity, fewer canned markers => higher perplexity
    diversity_factor = (0.55 * hapax_ratio + 0.45 * min(1.0, ttr * 1.25))
    predictability_penalty = min(0.85, 0.18 * marker_density + 0.55 * bigram_repeat_rate)

    base_pp = 22.0 + (unigram_entropy * 6.5) * diversity_factor * (1.0 - 0.45 * predictability_penalty)
    if avg_word_len > 5.0 and marker_hits >= 2:
        base_pp *= 0.72
    if hapax_ratio > 0.72 and marker_hits == 0:
        base_pp *= 1.32

    perplexity = round(max(12.0, min(160.0, base_pp)), 2)

    # Predictability score [0, 1] (higher = more likely AI)
    pp_signal = max(0.0, min(1.0, (78.0 - perplexity) / 55.0))
    marker_signal = max(0.0, min(1.0, marker_density / 2.2))
    formal_signal = 1.0 if (4.8 <= avg_word_len <= 6.5 and 0.36 <= func_ratio <= 0.52) else 0.35

    ai_lex_score = 0.55 * pp_signal + 0.30 * marker_signal + 0.15 * formal_signal
    return perplexity, round(ai_lex_score, 4)


def compute_ai_detection(text: str, sentences: list[str]) -> dict[str, Any]:
    """
    Module 4: Synthetic AI Text Analysis using Perplexity & Burstiness (Sentence Length Variance).
    Implements sigma^2 = (1/N) * sum((L_i - mu)^2) from Synopsis Section 8.1.2.
    """
    words = _tokenize_words(text)
    if not sentences or len(words) < 12:
        return {
            "ai_score": 0.0,
            "perplexity": 0.0,
            "burstiness_variance": 0.0,
            "mean_sentence_length": 0.0,
            "std_sentence_length": 0.0,
            "vocabulary_richness": 0.0,
            "sentence_ai": [{"prob": 0.0, "flagged": False, "reason": ""} for _ in sentences],
        }

    # Sentence character lengths L_i and word lengths W_i
    char_lengths = [len(s) for s in sentences]
    word_lengths = [max(1, len(_tokenize_words(s))) for s in sentences]
    n_sents = len(sentences)

    mu_chars = sum(char_lengths) / n_sents
    variance_chars = sum((l - mu_chars) ** 2 for l in char_lengths) / n_sents
    std_chars = math.sqrt(variance_chars)
    cv_chars = std_chars / max(1.0, mu_chars)

    mu_words = sum(word_lengths) / n_sents
    variance_words = sum((w - mu_words) ** 2 for w in word_lengths) / n_sents
    std_words = math.sqrt(variance_words)
    cv_words = std_words / max(1.0, mu_words)

    # Burstiness uniformity signal: low CV & low variance => more likely AI
    combined_cv = 0.5 * cv_chars + 0.5 * cv_words
    # Typical AI text has combined_cv ~ 0.12 - 0.30; Human text ~ 0.42 - 0.90
    if n_sents >= 3:
        burstiness_ai_signal = max(0.0, min(1.0, (0.48 - combined_cv) / 0.28))
    else:
        burstiness_ai_signal = 0.35

    text_lower = text.lower()
    perplexity, lex_ai_signal = _compute_text_entropy_and_perplexity(words, text_lower)

    # Syntactic cadence: LLMs often start multiple sentences with formal transitions or uniform 16-26 word length
    uniform_band_count = sum(1 for w in word_lengths if 13 <= w <= 28)
    uniform_band_ratio = uniform_band_count / n_sents

    # Personal / conversational markers strongly indicate human writing
    human_cues = len(re.findall(
        r"\b(i|my|me|we|our|honestly|actually|wait|guess|felt|tried|personally|though|anyway)\b|[!?;—]",
        text_lower,
    ))
    human_cue_density = human_cues / max(1.0, len(words) / 50.0)
    human_dampener = min(0.45, human_cue_density * 0.14)

    raw_ai_prob = (
        0.44 * lex_ai_signal
        + 0.38 * burstiness_ai_signal
        + 0.18 * uniform_band_ratio
        - human_dampener
    )
    overall_ai_score = round(max(0.0, min(100.0, raw_ai_prob * 100.0)), 2)

    # Boost clear synthetic paragraphs (low burstiness + low perplexity + markers)
    if burstiness_ai_signal > 0.65 and lex_ai_signal > 0.65 and human_dampener < 0.08:
        overall_ai_score = round(min(98.5, max(overall_ai_score, 86.0 + 10.0 * lex_ai_signal)), 2)
    # Dampen clearly organic human writing
    elif combined_cv >= 0.48 and perplexity >= 65.0 and human_dampener >= 0.08:
        overall_ai_score = round(min(overall_ai_score, 12.5), 2)

    # Per-sentence AI probability scoring for Dual-Panel Red Highlighting
    sentence_ai = []
    for i, sent in enumerate(sentences):
        s_lower = sent.lower()
        s_words = _tokenize_words(sent)
        w_len = len(s_words)
        c_len = len(sent)

        # Closeness to document mean sentence length (low deviation => uniform cadence)
        rel_dev = abs(c_len - mu_chars) / max(1.0, mu_chars)
        uniformity_score = max(0.0, 1.0 - rel_dev * 1.4)

        has_marker = any(m in s_lower for m in _LLM_DISCOURSE_MARKERS)
        has_human = bool(re.search(
            r"\b(i|my|me|we|our|honestly|actually|felt|tried|personally)\b|[!?]",
            s_lower,
        ))

        sent_prob = (
            0.55 * (overall_ai_score / 100.0)
            + 0.25 * uniformity_score
            + (0.24 if has_marker else 0.0)
            + (0.10 if 14 <= w_len <= 28 else 0.0)
            - (0.30 if has_human else 0.0)
        )
        sent_prob_pct = round(max(0.0, min(99.0, sent_prob * 100.0)), 1)

        flagged = overall_ai_score >= 30.0 and sent_prob_pct >= 58.0
        reasons = []
        if flagged:
            if has_marker:
                reasons.append("Predictable LLM transition phrasing")
            if uniformity_score >= 0.65:
                reasons.append(f"Uniform cadence near mean length ({round(mu_chars)} chars)")
            if perplexity < 65.0:
                reasons.append(f"Low sequence perplexity ({perplexity})")
            if not reasons:
                reasons.append("Low burstiness & synthetic statistical predictability")

        sentence_ai.append({
            "prob": sent_prob_pct,
            "flagged": flagged,
            "reason": "; ".join(reasons),
        })

    vocab_richness = round(len(set(words)) / max(1, len(words)) * 100.0, 2)

    return {
        "ai_score": overall_ai_score,
        "perplexity": perplexity,
        "burstiness_variance": round(variance_chars, 2),
        "mean_sentence_length": round(mu_chars, 2),
        "std_sentence_length": round(std_chars, 2),
        "vocabulary_richness": vocab_richness,
        "sentence_ai": sentence_ai,
    }


def analyze_document(text: str, corpus: list[dict[str, Any]] | None = None) -> dict[str, Any]:
    """Run full dual-engine Smart-Integrity audit on a document."""
    corpus = corpus or []
    clean_text = _normalize_whitespace(text)
    sentences = split_sentences(clean_text)
    words = _tokenize_words(clean_text)

    plag_result = compute_plagiarism(clean_text, sentences, corpus)
    ai_result = compute_ai_detection(clean_text, sentences)

    plagiarism_score = plag_result["plagiarism_score"]
    ai_score = ai_result["ai_score"]
    peak_risk = max(plagiarism_score, ai_score)

    # Risk thresholds per Synopsis Module 5: Green < 15%, Yellow 15-30%, Red > 30%
    if peak_risk > 30.0:
        risk_level = "high"
    elif peak_risk >= 15.0:
        risk_level = "medium"
    else:
        risk_level = "low"

    flagged_sentences = []
    for idx, sent in enumerate(sentences):
        p_info = plag_result["sentence_matches"][idx]
        a_info = ai_result["sentence_ai"][idx]

        is_plag = p_info["sim"] >= 38.0
        is_ai = a_info["flagged"]

        if is_plag and is_ai:
            flag_type = "both"
            reason = f"{p_info['reason']} | {a_info['reason']}"
        elif is_plag:
            flag_type = "plagiarism"
            reason = p_info["reason"]
        elif is_ai:
            flag_type = "ai"
            reason = a_info["reason"]
        else:
            flag_type = "none"
            reason = "Original human-authored sentence"

        flagged_sentences.append({
            "index": idx,
            "sentence": sent,
            "flag_type": flag_type,
            "plagiarism_sim": p_info["sim"],
            "ai_prob": a_info["prob"],
            "matched_source": p_info["matched_source"],
            "reason": reason,
        })

    return {
        "plagiarism_score": plagiarism_score,
        "ai_score": ai_score,
        "risk_level": risk_level,
        "matched_sources": plag_result["matched_sources"],
        "flagged_sentences": flagged_sentences,
        "metrics": {
            "perplexity": ai_result["perplexity"],
            "burstiness_variance": ai_result["burstiness_variance"],
            "mean_sentence_length": ai_result["mean_sentence_length"],
            "std_sentence_length": ai_result["std_sentence_length"],
            "vocabulary_richness": ai_result["vocabulary_richness"],
            "word_count": len(words),
            "sentence_count": len(sentences),
            "plagiarized_sentences": sum(
                1 for f in flagged_sentences if f["flag_type"] in ("plagiarism", "both")
            ),
            "ai_sentences": sum(
                1 for f in flagged_sentences if f["flag_type"] in ("ai", "both")
            ),
        },
    }
