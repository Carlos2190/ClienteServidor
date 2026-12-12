# NODO 1 - CLIENTE: solo archivos estáticos, sin PHP ni acceso a la base de datos
FROM nginx:stable-alpine
RUN apk add --no-cache curl
COPY docker/cliente/nginx.conf /etc/nginx/conf.d/default.conf
COPY docker/cliente/servidor-no-disponible.html /usr/share/nginx/html/
COPY public/assets /usr/share/nginx/html/assets
