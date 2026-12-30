# AI-Generated: Uses OpenCode (Claude)
FROM python:3.13-slim
COPY docker/docs-requirements.txt /tmp/requirements.txt
RUN pip install --no-cache-dir -r /tmp/requirements.txt
WORKDIR /work
