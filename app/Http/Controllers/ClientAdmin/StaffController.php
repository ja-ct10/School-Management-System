<?php

namespace App\Http\Controllers\ClientAdmin;

use App\Http\Controllers\Controller;

use App\Models\User;
use App\Models\NewUser;
use App\Models\Agency;
use App\Models\Store;
use App\Models\Area;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str; // For generating UUIDs

class StaffController extends Controller
{
    protected $mainModel;
    protected $mainTbl;
    protected $title;

    public function __construct()
    {
        $this->title = 'Staff';
        $this->mainModel = 'App\\Models\\NewUser'; // Set your model class name here
        $this->mainTbl = 'users'; // Set your table name here
    }

    public function index()
    {

        /* if (!$this->validateUserAccess($this->title)) {
            return redirect("forbidden", 303);
        } */

        $data = [
            //"access" => $this->validateUserAccess($this->title),
            "title" => $this->title,
            "card_title" => $this->title . " List",
            "ths" => [
                "ID",
                "Name",
                "Email",
                "Member Since",
                "Status",
                "Action"
            ],
        ];

        return view('client-admin.staff')->with($data);
    }

    public function loadItems(Request $request)
    {
        $whereUsers = [
            ['id', '!=', Auth::id()]
        ];

        $this->DATA["data"]["items"] =
            NewUser::where($whereUsers)
            ->whereNotIn('Profile', [1, 2])
            ->select(
                'users.uuid as _uuid',
                DB::raw("CONCAT(users.last_name, ', ', users.first_name) as name"),
                'users.email',
                'users.created_at',
                'users.is_active',
            )
            ->get();

        if (count($this->DATA["data"]["items"]) > 0) {
            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data found successfully!";
            $this->DATA["data"]["tbl"] = array_search($this->mainModel, $this->MODELS);
        }

        return response()->json($this->DATA);
    }

    public function loadItem(Request $request)
    {
        if ($request->has('id')) {
            $this->DATA["data"]["item"] = NewUser::where([['uuid', $request->id]])
                ->select(
                    'users.uuid as _uuid',
                    'users.first_name',
                    'users.middle_name',
                    'users.last_name',
                    'users.email',
                    'users.username',
                    'users.is_active',
                )
                ->first();


            if ($this->DATA["data"]["item"]) {
                $this->DATA["remarks"] = "success";
                $this->DATA["message"] = "Data found successfully!";
            }
        }

        return response()->json($this->DATA);
    }

    public function saveData(Request $request)
    {
        /* $access = $this->validateUserAccess($this->title);
        // access with less than 2 can't add or edit
        if ($access < 2) {
            return redirect('forbidden', 303);
        }
        // access 2 can't edit item, so if id has value then return
        if ($request->id && $access == 2) {
            return redirect('unauthorized', 303);
        } */
        $request->merge(['username' => $request->email]);
        $id = $request->id;
        if ($request->has('id') && $id > 0) {
            $user = User::where('uuid', $id)->first();
            $id = $user->id;
        }

        // Validate the request data
        $validator = \Validator::make($request->all(), NewUser::rules($id), NewUser::$messages);
        if ($validator->fails()) {
            // Validation failed
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        $name = trim($request->first_name . " " . $request->middle_name . " " . $request->last_name);

        $standardData = [
            'name' => $name,
            'last_name' => $request->last_name,
            'first_name' => $request->first_name,
            'middle_name' => $request->middle_name,
            'email' => $request->email,
            'username' => $request->username,
            'is_active' => $request->is_active,
            'created_at' => now(),
            'Super_Admin' => 1,
        ];

        // Wrap the database operations in a try-catch block
        try {
            // Start a database transaction
            DB::beginTransaction();

            // Check if the ID is present in the request
            if ($request->has('id') && $request->id > 0) {
                // If ID is present, update an existing record
                $_uuid = $request->id;
                $model = $this->mainModel::where('uuid', $_uuid)->firstOrFail();
                $updateData = [
                    'updated_by' => Auth::id(),
                ];
                $mergedData = array_merge($standardData, $updateData);
                $model->update($mergedData);

                $this->DATA["message"] = "Data successfully saved in database!";
            } else {
                // If ID is not present, create a new record
                $_uuid = Str::uuid();
                $insertData = [
                    'updated_by' => Auth::id(),
                    'created_by' => Auth::id(),
                    'email_verified_at' => now(),
                    'uuid' => $_uuid,
                    'password' => Hash::make($request->username),
                ];
                $mergedData = array_merge($standardData, $insertData);
                $model = new $this->mainModel($mergedData);
                $model->save();

                $this->DATA["message"] = "Data successfully inserted in database!";
            }
            $standardData["_uuid"] = $_uuid;
            $this->DATA["data"]["item"] = $standardData;

            // Commit the transaction if everything is successful
            DB::commit();
            $this->DATA["remarks"] = "success";
        } catch (\Exception $e) {
            // An exception occurred, rollback the transaction
            DB::rollBack();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = print_r($e);
        }

        return response()->json($this->DATA);
    }

    public function getUserAccount()
    {
        $pass_changed = Hash::check("01234", auth()->user()->password) ? "true" : "false";
        $data["pass_changed"] = $pass_changed;
        $data["user_details"] = NewUser::where([['users.id', Auth::id()]])
            ->select(
                'users.id',
                'users.name',
                'users.email',
                'users.username',
            )
            ->first();

        return view('user_account')->with($data);
    }

    public function changePassword(Request $request)
    {

        if ($request->new_password != $request->confirm_new_password) {
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "New and confirm password mismatch!";
            $this->DATA["data"]["inputErr"]["new_password"][] = $this->DATA["message"];
            $this->DATA["data"]["inputErr"]["confirm_new_password"][] = $this->DATA["message"];
            return response()->json($this->DATA);
        }

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Current password is incorrect!";
            $this->DATA["data"]["inputErr"]["current_password"][] = $this->DATA["message"];
            return response()->json($this->DATA);
        }

        $user->update([
            'password' => bcrypt($request->new_password),
        ]);
        $this->DATA["remarks"] = "success";
        $this->DATA["message"] = "Password changed successfully";

        return response()->json($this->DATA);
    }

    public function updateUserAccount(Request $request)
    {
        $user = Auth::user();
        $validator = \Validator::make($request->all(), NewUser::rules(Auth::id(), auth()->user()->profile), NewUser::$messages);
        if ($validator->fails()) {
            // Validation failed
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        $user->update([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
        ]);
        $this->DATA["remarks"] = "success";
        $this->DATA["message"] = "User account changed successfully";

        return response()->json($this->DATA);
    }
}
