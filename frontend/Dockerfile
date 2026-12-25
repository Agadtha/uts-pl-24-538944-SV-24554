# Tahap 1: build aplikasi Vue dengan Node.js
FROM node:22-alpine3.23@sha256:6868d4695b947ee120bffaa463fecd68cde370d7bfec92955e7c8ac576b4f475 AS build
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
# Alamat API relatif: browser memanggil /api di alamat frontend, lalu Nginx meneruskannya ke backend
ARG VITE_API_BASE_URL=/api
ENV VITE_API_BASE_URL=$VITE_API_BASE_URL
RUN npm run build

# Tahap 2: sajikan hasil build dengan Nginx (tanpa node_modules)
FROM nginx/nginx-unprivileged:1.30.9-alpine@sha256:b21a4fb0c5ab736b3f6f6f268d1b99880a1e5b3d45bab58791280ec317aaa25d
# Nama service backend di jaringan Docker Compose (bukan alamat IP)
ENV BACKEND_HOST=backend \
    BACKEND_PORT=8000
COPY nginx/default.conf.template /etc/nginx/templates/default.conf.template
COPY --from=build /app/dist /usr/share/nginx/html
USER root
RUN apk upgrade --no-cache
USER 101
EXPOSE 8080
