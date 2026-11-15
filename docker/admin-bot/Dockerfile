FROM python:3.12-bookworm

WORKDIR /bot

COPY requirements.txt .

RUN pip install --no-cache-dir -r requirements.txt \
    && playwright install --with-deps chromium

COPY bot.py .

CMD ["python", "-u", "bot.py"]