<?php

namespace App\Http\Controllers\ClientAdmin;

use App\Http\Controllers\Controller;

use App\Models\Announcements;
use App\Models\Comments;
use App\Models\Likes;
use App\Models\User;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class HomeController extends Controller
{  
    public function index()
    {
        $data = [
            "title" => 'Home',
            "card_title" => "School Announcements",
        ];

        return view('client-admin.home', $data);
    }
}