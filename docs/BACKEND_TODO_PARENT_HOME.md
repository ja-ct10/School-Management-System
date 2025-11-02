# Backend TODO - Parent Home Module

## Overview
This module allows parents to view announcements and add/edit/delete comments.

## Database Requirements

### 1. Create Migration: announcements
```bash
php artisan make:migration create_announcements_table
```

**Table: announcements**
| Column | Type | Attributes |
|--------|------|------------|
| id | bigInteger | Primary Key |
| title | string | Required |
| content | text | Required |
| author | string | Default: 'Admin Office' |
| published_at | timestamp | Nullable |
| created_by | foreignId | Nullable, references users.id |
| timestamps | - | created_at, updated_at |
| soft_deletes | - | deleted_at |

**Indexes:**
- Index on published_at for sorting
- Foreign key on created_by

### 2. Create Migration: announcement_comments
```bash
php artisan make:migration create_announcement_comments_table
```

**Table: announcement_comments**
| Column | Type | Attributes |
|--------|------|------------|
| id | bigInteger | Primary Key |
| announcement_id | foreignId | Required, references announcements.id, cascade on delete |
| user_id | foreignId | Required, references users.id, cascade on delete |
| text | text | Required, max 1000 chars |
| timestamps | - | created_at, updated_at |
| soft_deletes | - | deleted_at |

**Indexes:**
- Foreign key on announcement_id
- Foreign key on user_id
- Composite index on (announcement_id, created_at)

## Models Required

### 1. Announcement Model
**Location:** `app/Models/Announcement.php`

```php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Announcement extends Model
{
    use SoftDeletes;
    
    protected $fillable = [
        'title',
        'content', 
        'author',
        'published_at',
        'created_by'
    ];
    
    protected $casts = [
        'published_at' => 'datetime'
    ];
    
    // Relationships
    public function comments()
    {
        return $this->hasMany(AnnouncementComment::class);
    }
    
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    
    // Scopes
    public function scopePublished($query)
    {
        return $query->whereNotNull('published_at')
                    ->where('published_at', '<=', now());
    }
}
```

### 2. AnnouncementComment Model
**Location:** `app/Models/AnnouncementComment.php`

```php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AnnouncementComment extends Model
{
    use SoftDeletes;
    
    protected $fillable = [
        'announcement_id',
        'user_id',
        'text'
    ];
    
    // Relationships
    public function announcement()
    {
        return $this->belongsTo(Announcement::class);
    }
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
    // Helper method
    public function isOwnedBy($userId)
    {
        return $this->user_id === $userId;
    }
}
```

## Controllers Required

### 1. ParentController
**Location:** `app/Http/Controllers/ParentController.php`

```php
<?php
namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\Request;

class ParentController extends Controller
{
    /**
     * Display parent home with announcements
     */
    public function index()
    {
        $announcements = Announcement::with(['comments.user'])
            ->published()
            ->latest('published_at')
            ->get()
            ->map(function($announcement) {
                // Add is_owner flag to comments
                $announcement->comments->transform(function($comment) {
                    $comment->is_owner = $comment->user_id === auth()->id();
                    $comment->user_name = $comment->user->name;
                    return $comment;
                });
                
                // Add comments count
                $announcement->comments_count = $announcement->comments->count();
                
                return $announcement;
            });
        
        return view('parent.home', compact('announcements'));
    }
}
```

### 2. AnnouncementCommentController
**Location:** `app/Http/Controllers/AnnouncementCommentController.php`

```php
<?php
namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AnnouncementComment;
use Illuminate\Http\Request;

class AnnouncementCommentController extends Controller
{
    /**
     * Store a new comment
     */
    public function store(Request $request, Announcement $announcement)
    {
        $validated = $request->validate([
            'text' => 'required|string|max:1000'
        ]);
        
        $comment = $announcement->comments()->create([
            'user_id' => auth()->id(),
            'text' => $validated['text']
        ]);
        
        $comment->load('user');
        
        return response()->json([
            'success' => true,
            'message' => 'Comment posted successfully',
            'comment' => [
                'id' => $comment->id,
                'user_name' => $comment->user->name,
                'text' => $comment->text,
                'created_at' => $comment->created_at->format('M d, Y'),
                'is_owner' => true
            ]
        ]);
    }
    
    /**
     * Update an existing comment
     */
    public function update(Request $request, AnnouncementComment $comment)
    {
        // Authorization check
        if ($comment->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to edit this comment'
            ], 403);
        }
        
        $validated = $request->validate([
            'text' => 'required|string|max:1000'
        ]);
        
        $comment->update($validated);
        
        return response()->json([
            'success' => true,
            'message' => 'Comment updated successfully',
            'comment' => [
                'id' => $comment->id,
                'text' => $comment->text
            ]
        ]);
    }
    
    /**
     * Delete a comment
     */
    public function destroy(AnnouncementComment $comment)
    {
        // Authorization check
        if ($comment->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to delete this comment'
            ], 403);
        }
        
        $comment->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'Comment deleted successfully'
        ]);
    }
}
```

## Routes Configuration

**Add to `routes/web.php`:**
```php
Route::middleware(['auth'])->group(function () {
    Route::get('/parent/home', [App\Http\Controllers\ParentController::class, 'index'])
        ->name('parent.home');
});
```

**Add to `routes/api.php`:**
```php
Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/announcements/{announcement}/comments', [
        App\Http\Controllers\AnnouncementCommentController::class, 
        'store'
    ]);
    Route::put('/comments/{comment}', [
        App\Http\Controllers\AnnouncementCommentController::class, 
        'update'
    ]);
    Route::delete('/comments/{comment}', [
        App\Http\Controllers\AnnouncementCommentController::class, 
        'destroy'
    ]);
});
```

## Testing Checklist

- [ ] Run migrations: `php artisan migrate`
- [ ] Create test data in database (announcements)
- [ ] Visit `/parent/home` - verify page loads
- [ ] Test: Add comment to announcement
- [ ] Test: Edit own comment
- [ ] Test: Delete own comment
- [ ] Test: Cannot edit/delete other users' comments
- [ ] Test: CSRF token validation
- [ ] Test: Form validation (empty text, too long text)
- [ ] Test: Authorization middleware
- [ ] Test: Soft deletes work correctly

## API Response Format Reference

### Success Response Format:
```json
{
    "success": true,
    "message": "Operation successful",
    "data": {
        // Resource data here
    }
}
```

### Error Response Format:
```json
{
    "success": false,
    "message": "Error description",
    "errors": {
        "field_name": ["Validation error message"]
    }
}
```

## Security Considerations

1. **Authorization**: Only comment owners can edit/delete their comments
2. **CSRF Protection**: All POST/PUT/DELETE requests require CSRF token
3. **XSS Prevention**: Escape all user input in views
4. **SQL Injection**: Use Eloquent ORM, never raw queries
5. **Rate Limiting**: Consider adding rate limiting to comment endpoints
6. **Validation**: Always validate input on server side

## Future Enhancements

- [ ] Add pagination for announcements
- [ ] Add file attachments to announcements
- [ ] Add email notifications for new announcements
- [ ] Add real-time updates with Laravel Echo
- [ ] Add rich text editor for announcement content
- [ ] Add comment reply/threading feature
- [ ] Add like/reaction feature for comments
