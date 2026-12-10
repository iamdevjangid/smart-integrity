#!/usr/bin/env bash
set -e

mkdir -p /app/storage/uploads
chmod -R 777 /app/storage || true

# Start Python Flask NLP Microservice on 127.0.0.1:5000
echo "Starting Smart-Integrity Python NLP Microservice on port ${NLP_PORT:-5000}..."
/app/.venv/bin/python /app/nlp_service/app.py &
NLP_PID=$!

# Wait until Flask /health responds
for i in $(seq 1 20); do
    if curl -fsS "http://127.0.0.1:${NLP_PORT:-5000}/health" >/dev/null 2>&1; then
        echo "NLP Microservice is online."
        break
    fi
    sleep 0.5
done

# Trap exit to clean up Flask
trap 'kill $NLP_PID 2>/dev/null || true' EXIT

# Start PHP 8.3 Web Portal on 0.0.0.0:$PORT
PORT_TO_USE="${PORT:-8080}"
echo "Starting Smart-Integrity PHP Web Portal on 0.0.0.0:${PORT_TO_USE}..."
exec php -d upload_max_filesize=12M -d post_max_size=14M -S "0.0.0.0:${PORT_TO_USE}" -t /app/public
