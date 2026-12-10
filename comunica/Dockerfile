FROM node:22-alpine
RUN apk add --no-cache socat && npm install --global @comunica/query-sparql@5.2.4
COPY start.sh /start.sh
ENTRYPOINT ["sh", "/start.sh"]
