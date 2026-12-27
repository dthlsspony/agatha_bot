# python:3.12-slim (дайджест df5f432..., пуш 2026-12-19) содержит пустой /usr/local/bin/python3.12 —
# используем alpine-вариант, где бинарники валидны.
FROM python:3.12-alpine
ENV PYTHONDONTWRITEBYTECODE=1 PYTHONUNBUFFERED=1 PIP_NO_CACHE_DIR=1
WORKDIR /srv
COPY service/requirements.txt .
RUN apk add --no-cache gcc musl-dev libffi-dev postgresql-dev \
    && pip install --no-cache-dir -r requirements.txt
COPY service/ .
RUN addgroup -g 1000 -S agatha && adduser -u 1000 -S -G agatha agatha && chown -R agatha /srv
USER agatha
EXPOSE 8100
