FROM php:8.3-cli-bookworm

# Install Python 3, pip, curl, and PHP MySQL PDO extension dependencies
RUN apt-get update && apt-get install -y --no-install-recommends \
    python3 \
    python3-pip \
    python3-venv \
    curl \
    libsqlite3-dev \
    && docker-php-ext-install pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

# Install Python NLP dependencies into an isolated venv
COPY nlp_service/requirements.txt /app/nlp_service/requirements.txt
RUN python3 -m venv /app/.venv \
    && /app/.venv/bin/pip install --no-cache-dir -r /app/nlp_service/requirements.txt \
    && /app/.venv/bin/python -c "import nltk; nltk.download('punkt_tab', quiet=True); nltk.download('punkt', quiet=True)"

# Copy application source
COPY . /app

# Ensure storage & uploads directories are writable even under non-root UID (e.g., Hugging Face Spaces)
RUN mkdir -p /app/storage/uploads \
    && chmod -R 777 /app/storage \
    && chmod +x /app/docker-entrypoint.sh

ENV PORT=8080
ENV NLP_PORT=5000
ENV NLP_API_URL=http://127.0.0.1:5000
ENV PHP_CLI_SERVER_WORKERS=4

EXPOSE 8080

ENTRYPOINT ["/app/docker-entrypoint.sh"]
