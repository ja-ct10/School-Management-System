<?php

namespace App\Http\Controllers\ClientAdmin;

use App\Http\Controllers\Controller;

use App\Models\Parents;
use App\Models\NewUser;
use App\Models\User;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str; // For generating UUIDs
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Exception;

class ParentsController extends Controller
{
    protected $mainModel;
    protected $mainTbl;
    protected $title;

    public function __construct()
    {
        $this->title = 'Parents';
        $this->mainModel = 'App\\Models\\Parents'; // Set your model class name here
        $this->mainTbl = 'parent_infos'; // Set your table name here
    }

    public function index()
    {
        /* $access = $this->validateUserAccess($this->title);
        if (!$access) {
            return redirect("forbidden", 303);
        } */

        $data = [
            //"access" => $access,
            "title" => $this->title,
            "card_title" => $this->title . " List",
            "ths" => [
                "uuid",
                "Name",
                "Email",
                "Contacts (Tel | CP)",
                // "Students", // Create a relationship
                "Status",
                "Action",
            ],
        ];

        return view('client-admin.parents')->with($data);
    }

    public function minData(Request $request)
    {
        $this->DATA["data"]["items"] = $this->mainModel::where('is_deleted', 0)
            ->select(
                $this->mainTbl . '.id as _uuid',
                $this->mainTbl . '.name',
                $this->mainTbl . '.is_active'
            )
            ->get();

        if (count($this->DATA["data"]["items"]) > 0) {
            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data found successfully!";
        }

        return response()->json($this->DATA);
    }

    public function loadItems(Request $request)
    {
        $wheres = [
            ["users.is_deleted", 0],
            ["users.Profile", 1],
        ];
        $items = User::where($wheres)
            ->join($this->mainTbl, $this->mainTbl . '.user_id', '=', 'users.id')
            ->select([
                $this->mainTbl . '.uuid AS _uuid',
                DB::raw("CONCAT(users.last_name, ', ', users.first_name) as name"),
                DB::raw('CONCAT_WS(" | ", users.tel_no, users.cp_no) AS contacts'),
                'users.email',
                'users.is_active',
            ])
            ->get();

        if (count($items) > 0) {
            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data found successfully!";
            $this->DATA["data"]["items"] = $items;
            $this->DATA["data"]["tbl"] = array_search($this->mainModel, $this->MODELS);
        }

        return response()->json($this->DATA);
    }

    public function loadItem(Request $request)
    {
        if ($request->has('id')) {
            $this->DATA["data"]["item"] = $this->mainModel::where($this->mainTbl . ".uuid", $request->id)
                ->join("users", $this->mainTbl . '.user_id', '=', 'users.id')
                ->select([
                    $this->mainTbl . '.uuid AS _uuid',
                    $this->mainTbl . '.is_active',
                    $this->mainTbl . '.occupation',
                    'users.username',
                    'users.last_name',
                    'users.first_name',
                    'users.middle_name',
                    'users.email',
                    'users.tel_no',
                    'users.cp_no',
                ])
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

        // Validate the request data
        $validator = Validator::make($request->all(), $this->mainModel::rules($request->id), Parents::$messages);
        if ($validator->fails()) {
            // Validation failed
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        $user_id = "";
        if ($request->id) {
            $parentInfo = $this->mainModel::where('uuid', $request->id)->first();
            $user_id = $parentInfo->user->id;
        }

        // Validate the request data from User
        $validator = Validator::make($request->all(), NewUser::rules($user_id), NewUser::$messages);
        if ($validator->fails()) {
            // Validation failed
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        $standardData = [
            'first_name' => $request->first_name,
            'middle_name' => $request->middle_name,
            'last_name' => $request->last_name,
            'suffix' => $request->suffix,
            'birthdate' => $request->birthdate,
            'gender' => $request->gender,
            'civil_status' => $request->civil_status,
            'occupation' => $request->occupation,
            'house_no' => $request->house_no,
            'street_name' => $request->street_name,
            'barangay' => $request->barangay,
            'city' => $request->city,
            'province' => $request->province,
            'telephone' => $request->tel_no,
            'cellphone' => $request->cp_no,
            'email' => $request->email,

            'is_active' => $request->is_active,
        ];

        $userData = [
            'username' => $request->username,
            'name' => $request->first_name . " " . $request->last_name,
            'last_name' => $request->last_name,
            'first_name' => $request->first_name,
            'middle_name' => $request->middle_name,
            'email' => $request->email,
            'tel_no' => $request->tel_no,
            'cp_no' => $request->cp_no,

            'email_verified_at' => now(),
            'Profile' => 1, // parent profile
            'is_active' => $request->is_active,
        ];

        // Wrap the database operations in a try-catch block
        try {
            // Start a database transaction
            DB::beginTransaction();

            // Check if the ID is present in the request
            if ($request->has('id') && $request->id) {
                // If ID is present, update an existing record
                $_uuid = $request->id;
                $model = $this->mainModel::where('uuid', $_uuid)->firstOrFail();
                $updateData = [
                    'updated_by' => Auth::id(),
                ];
                $mergedData = array_merge($standardData, $updateData);
                $model->update($mergedData);

                $user_id = $model->user_id;
                $user = NewUser::where('id', $user_id)->firstOrFail();
                $mergedData = array_merge($userData, $updateData);
                $user->update($mergedData);

                $this->DATA["message"] = "Data successfully saved in database!";
            } else {
                // If ID is not present, create a new record
                $_uuid = Str::uuid();
                $insertData = [
                    'created_by' => Auth::id(),
                    'uuid' => $_uuid,
                ];

                $userData["password"] = Hash::make($request->username);
                $mergedData = array_merge($userData, $insertData);
                $user = new NewUser($mergedData);
                $user->save();
                $insertData["user_id"] = $user->id;

                $mergedData = array_merge($standardData, $insertData);
                $model = new $this->mainModel($mergedData);
                $model->save();

                $this->DATA["message"] = "Data successfully inserted in database!";
            }
            $standardData["_uuid"] = $_uuid;
            $this->DATA["data"]["item"] = array_merge($standardData, $userData);

            // Commit the transaction if everything is successful
            DB::commit();
            $this->DATA["remarks"] = "success";
        } catch (
            Exception $e
        ) {
            // An exception occurred, rollback the transaction
            DB::rollBack();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    public function deleteData(Request $request)
    {
        DB::beginTransaction();
        try {
            // If ID is present, update an existing record
            $model = $this->mainModel::where('uuid', $request->id)->firstOrFail();
            $model->update([
                'is_deleted' => 1,
                'updated_by' => Auth::id(),
            ]);

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data successfully tag deleted in database!";
            DB::commit();
        } catch (
            Exception $e
        ) {
            DB::rollback();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    public function selectOptions($filters = null, $select = null)
    {
        $this->mainModel = 'App\\Models\\User'; // Set your model class name here
        $this->mainTbl = 'users'; // Set your table name here
        $where = [];

        // Exclude deleted
        $where[] = [$this->mainTbl . '.is_deleted', 0];
        $where[] = [$this->mainTbl . '.Profile', 1]; // parent profile is 1

        if ($filters) {
            foreach ($filters as $filter_key => $filter_value) {
                $where[] = [$this->mainTbl . "." . $filter_key, $filter_value];
            }
        }

        if (!$select) {
            $select = [
                $this->mainTbl . ".uuid as _uuid",
                DB::raw("CONCAT(users.last_name, ', ', users.first_name) as name"),
            ];
        }

        return $this->mainModel::where($where)
            ->select($select)
            ->orderBy($this->mainTbl . ".last_name")
            ->orderBy($this->mainTbl . ".first_name")
            ->get();
    }
}
