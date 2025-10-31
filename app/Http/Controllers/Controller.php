<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Hash;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    public $DATA = [
        "remarks" => 'error',
        "message" => 'Something went wrong',
        "data" => [],
    ];

    public $MODELS = [
        "e947ac3a-a931-4909-ae85-72cc7d0fb580" => "App\\Models\\Parents",
        "dd0a2c39-9939-4ad7-8c96-297b1e7ed5f2" => "App\\Models\\Students",
        "548b4241-d322-48a5-8262-ac5d6e665bc2" => "App\\Models\\Enrollments",
        "a1b2c3d4-e5f6-7890-1234-567890abcdef" => "App\\Models\\Fees",
        "f0e1d2c3-b4a5-6789-0123-456789abcdef" => "App\\Models\\NewUser",
        // "78309fc7-bd15-4960-9d29-bb9abaa0bf5a" => "",
    ];

    public $GRADE_LEVELS = [
        "N" => "Nursery",
        "K1" => "Kindergarten 1",
        "K2" => "Kindergarten 2",
        "G1" => "Grade 1",
        "G2" => "Grade 2",
        "G3" => "Grade 3",
        "G4" => "Grade 4",
        "G5" => "Grade 5",
        "G6" => "Grade 6",
        "G7" => "Grade 7",
        "G8" => "Grade 8",
        "G9" => "Grade 9",
        "G10" => "Grade 10"
    ];

    public $DOWNPAYMENTS = [5000, 6000, 7000];

    public $MONTHS = [
        1 => 'January',
        2 => 'February',
        3 => 'March',
        4 => 'April',
        5 => 'May',
        6 => 'June',
        7 => 'July',
        8 => 'August',
        9 => 'September',
        10 => 'October',
        11 => 'November',
        12 => 'December'
    ];

    public $MESSAGES = [
        "validateTimeDiff" => [
            "code" => "AC01",
            "message" => "There seems to be an issue with the time. Please refresh the page.",
        ],
        "validatePunchBasedOnPreviousPunch" => [
            "code" => "AC02",
            "message" => "There seems to be an issue with the punch. Please refresh the page.",
        ]
    ];

    public function validateUserAccess($module)
    {
        if (Hash::check("01234", auth()->user()->password)) {
            return $this->redirectToChangedPass();
        }

        if (auth()->user()->Super_Admin) {
            return 4;
        }

        return auth()->user()[$module];
    }

    public function redirectToChangedPass()
    {
        $users = new UsersController;
        return $users->getUserAccount();
    }
}