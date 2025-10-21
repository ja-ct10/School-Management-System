#1. https://laravel.com/docs/10.x/installation
#2. composer create-project laravel/laravel [app_name]
#3. composer require jeroennoten/laravel-adminlte
#4. php artisan adminlte:install
#5. composer require laravel/ui
#6. php artisan ui bootstrap --auth
#7. php artisan adminlte:install --only=auth_views
#8. git remote add origin https://gitlab.com/jptrans.dev70/20ten-prf.git
#9. git pull
#10. git checkout -b [for_del_branch]
#11. git add .
#12. git commit -m del
#13. git push
#14. git switch dev
#15. php artisan serve

#created_by
#created_at
#modified_by
#modified_at
#is_deleted

// for error fruitcake cors .....
#1. composer dump-autoload
#2. composer install
#3. php artisan route:cache
#4. php artisan config:cache

// $userID = User::where("token", $employee)->value("id"); for instance of retreiving the actual column value only
