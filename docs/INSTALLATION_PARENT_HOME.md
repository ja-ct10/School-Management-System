# Installation Guide - Parent Home Module

## Prerequisites
- Existing Laravel project with authentication
- Node.js and npm installed
- Database connection configured

## Step 1: Copy Files

1. **Blade Template**: Copy to `resources/views/parent/home.blade.php`
2. **CSS File**: Copy to your CSS location (check existing structure)
3. **JavaScript**: Copy to your JS location (check existing structure)

## Step 2: Update Asset Configuration

### If using Vite (Laravel 9+):
Edit `vite.config.js`:
```javascript
export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/parent.css', // Add this
                'resources/js/app.js',
                'resources/js/pages/parent-home.js' // Add this
            ],
            refresh: true,
        }),
    ],
});
```

Run: `npm run build` or `npm run dev`

### If using Laravel Mix:
Edit `webpack.mix.js`:
```javascript
mix.js('resources/js/app.js', 'public/js')
   .js('resources/js/pages/parent-home.js', 'public/js/pages')
   .css('resources/css/app.css', 'public/css')
   .css('resources/css/parent.css', 'public/css');
```

Run: `npm run production` or `npm run dev`

## Step 3: Update Routes

1. Add route section to `routes/web.php` (see file for details)
2. Add API routes to `routes/api.php` (see file for details)

## Step 4: Test Frontend

1. Visit: `http://your-domain.com/parent/home`
2. Verify page displays with sample announcements
3. Test comment interactions (uses simulation code)

## Step 5: When Backend is Ready

1. **Remove sample data** from Blade template (the `@php` block)
2. **Uncomment fetch API calls** in JavaScript
3. **Remove setTimeout simulation** code
4. **Update routes** - remove temporary placeholders
5. **Test all CRUD operations** with real backend

## Troubleshooting

### Styles not loading
- Check your asset compilation: `npm run build`
- Clear cache: `php artisan cache:clear`
- Check browser console for 404 errors

### JavaScript not working
- Verify file path in Blade template
- Check browser console for errors
- Ensure CSRF token meta tag exists in layout

### Page not found
- Check route is registered: `php artisan route:list`
- Clear route cache: `php artisan route:clear`
- Verify middleware is correct

## Customization

### Change Colors
Edit your CSS file and update color values:
```css
.announcements-header {
    background-color: #your-color;
}
```

### Change Date Format
In Blade template:
```blade
{{ \Carbon\Carbon::parse($announcement->date)->format('Y-m-d') }}
```

### Add Pagination
When backend is ready, in controller:
```php
$announcements = Announcement::with(['comments.user'])
    ->published()
    ->latest('published_at')
    ->paginate(10);
```

In Blade template:
```blade
{{ $announcements->links() }}
```
