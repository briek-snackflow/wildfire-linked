# Comunica als SPARQL-endpoint. Het slaat zelf niets op: bij elke query leest het de Turtle-bestanden uit de pod.
FROM node:22-alpine
RUN npm install --global @comunica/query-sparql@5.2.4
ENTRYPOINT ["comunica-sparql-http"]
