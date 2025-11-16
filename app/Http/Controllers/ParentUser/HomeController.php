<?php

namespace App\Http\Controllers\ParentUser;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $data = [
            "title" => 'Home',
            "card_title" => "School Announcements",
        ];

        return view('parent.home', $data);
    }
}