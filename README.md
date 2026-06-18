php artisan optimize:clear
php artisan config:clear

php artisan make:controller UserController --api

php artisan make:migration add_campo_to_documentos --table=documentos

php artisan make:migration add_campo_to_users --table=users

wget -O /dev/null "https://dominio/api/cron?token=SEU_CRON_SECRET"
