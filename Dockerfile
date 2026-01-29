# ベースとなる公式のPHP 8.2 + Apache イメージを使用
FROM php:8.2-apache

# MySQLドライバ (pdo_mysql) を含む、一般的な拡張機能をインストール
RUN docker-php-ext-install pdo_mysql

RUN echo "date.timezone = Asia/Tokyo" > /usr/local/etc/php/conf.d/timezone.ini