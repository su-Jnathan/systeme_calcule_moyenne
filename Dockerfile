# Image PHP 8.3 avec Apache (mbstring est déjà inclus)
FROM php:8.3-apache

# Fichiers de l'application
COPY index.php calcul.php javascript.js style.css /var/www/html/

EXPOSE 80
