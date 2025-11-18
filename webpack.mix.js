const mix = require('laravel-mix');

mix.js('resources/js/app.js', 'public/js')
   .js('resources/js/client-admin/admin_custom.js', 'public/js/client-admin')
   .js('resources/js/client-admin/parents.js', 'public/js/client-admin')
   .js('resources/js/client-admin/users.js', 'public/js/client-admin')
   .js('resources/js/client-admin/students.js', 'public/js/client-admin')
   .js('resources/js/client-admin/payments.js', 'public/js/client-admin')
   .js('resources/js/client-admin/fees.js', 'public/js/client-admin')
   .js('resources/js/client-admin/enrollments.js', 'public/js/client-admin')
   .js('resources/js/client-admin/home.js', 'public/js/client-admin')
   .js('resources/js/parent/admin_custom.js', 'public/js/parent')
   .js('resources/js/parent/parent-registration.js', 'public/js/parent')
   .js('resources/js/parent/students.js', 'public/js/parent')
   .js('resources/js/parent/payments.js', 'public/js/parent')
   .js('resources/js/parent/enrollments.js', 'public/js/parent')
   .js('resources/js/parent/home.js', 'public/js/parent')
   .sass('resources/sass/app.scss', 'public/css')
   .sourceMaps();
