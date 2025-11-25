<?php

namespace App\Http\Controllers\ClientAdmin;

use App\Http\Controllers\Controller;

use App\Models\Students;
use App\Models\NewUser;
use App\Models\User;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str; // For generating UUIDs
use Illuminate\Support\Facades\Hash;

class StudentsController extends Controller
{
    protected $mainModel;
    protected $mainTbl;
    protected $title;

    public function __construct()
    {
        $this->title = 'Students';
        $this->mainModel = 'App\\Models\\Students'; // Set your model class name here
        $this->mainTbl = 'student_infos'; // Set your table name here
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
                "Grade Level",
                "Name",
                "Email",
                "Contacts (Tel | CP)",
                "Parents/Guardian", // Create a relationship
                "Status",
                "Action",
            ],
            "grade_levels" => $this->GRADE_LEVELS,
        ];

        $parents = new ParentsController(new \App\Services\ParentService);
        $data["parents"] = $parents->selectOptions();

        return view('client-admin.students')->with($data);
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
            ["users.Profile", 2],
        ];

        $items = User::where($wheres)
            ->join($this->mainTbl, $this->mainTbl . '.user_id', '=', 'users.id')
            ->leftJoin("users AS parents", 'parents.id', '=', $this->mainTbl . '.parent_user_id')
            ->leftJoin('enrollments', function ($join) {
                $join->on('enrollments.student_id', '=', 'users.id')
                    ->where('enrollments.is_deleted', 0);
            })
            ->select([
                $this->mainTbl . '.uuid AS _uuid',
                DB::raw("CONCAT(users.last_name, ', ', users.first_name) as name"),
                DB::raw("CONCAT(parents.last_name, ', ', parents.first_name) as parent_name"),
                DB::raw('CONCAT(users.tel_no, " | ", users.CP_no) AS contacts'),
                'users.email',
                'users.is_active',
                DB::raw("CASE 
                        WHEN enrollments.grade_level IS NOT NULL 
                        THEN enrollments.grade_level 
                        ELSE 'NOT ENROLLED' 
                     END AS grade_level")
            ])
            ->where(function ($query) {
                $query->whereNull('enrollments.created_at')
                    ->orWhere('enrollments.created_at', function ($query) {
                        $query->selectRaw('MAX(created_at)')
                            ->from('enrollments')
                            ->where('enrollments.student_id', '=', DB::raw('users.id')) // Ensure it matches the user
                            ->where('enrollments.is_deleted', 0);
                    });
            })
            ->orderBy('enrollments.created_at', 'desc')
            ->orderBy('users.last_name')
            ->orderBy('users.first_name')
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
                ->join("users AS parent", $this->mainTbl . '.parent_user_id', '=', 'parent.id')
                ->select([
                    $this->mainTbl . '.uuid AS _uuid',
                    $this->mainTbl . '.is_active',

                    $this->mainTbl . '.parent_relation_id',
                    $this->mainTbl . '.gender',
                    $this->mainTbl . '.date_of_birth',
                    $this->mainTbl . '.address',
                    $this->mainTbl . '.nationality',
                    $this->mainTbl . '.religion',

                    'parent.uuid as parent_user_id',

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

    public function loadDetailedItem($uuid)
    {
        $item = Students::where($this->mainTbl . '.uuid', $uuid)
            ->with([
                'parent',
                'user',
                'enrollments'
            ])
            ->first();
        return response()->json($item);
    }

    public function getLatestEnrollment($uuid)
    {
        $item = Students::where($this->mainTbl . '.uuid', $uuid)
            ->with([
                'parent',
                'user',
                'enrollments'
            ])
            ->first();
        return response()->json($item->enrollments()->orderBy('id', 'desc')->first());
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
        $validator = \Validator::make($request->all(), $this->mainModel::rules($request->id), $this->mainModel::$messages);
        if ($validator->fails()) {
            // Validation failed
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please review and correct the errors below.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        $user_id = "";
        if ($request->id) {
            $studentInfo = $this->mainModel::where('uuid', $request->id)->first();
            $user_id = $studentInfo->user->id;
        }
        // Validate the request data from User
        $validator = \Validator::make($request->all(), NewUser::rules($user_id, 2), NewUser::$messages);
        if ($validator->fails()) {
            // Validation failed
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please review and correct the errors below.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        // for future, implement extra validation if parent exist/active/deleted??
        $request["parent_user_id"] = User::where("uuid", $request->parent_user_id)->value("id");

        $standardData = [
            'parent_user_id' => $request->parent_user_id,
            'parent_relation_id' => $request->parent_relation_id,
            'gender' => $request->gender,
            'date_of_birth' => $request->date_of_birth,
            'address' => $request->address,
            'nationality' => $request->nationality,
            'religion' => $request->religion,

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
            'Profile' => 2, // Student profile
            'is_active' => $request->is_active,
        ];

        // Wrap the database operations in a try-catch block
        // try {
        //     // Start a database transaction
        //     DB::beginTransaction();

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
        $this->DATA["data"]["item"] = array_merge($standardData, $userData);;

        // Commit the transaction if everything is successful
        DB::commit();
        $this->DATA["remarks"] = "success";
        // } catch (\Exception $e) {
        //     // An exception occurred, rollback the transaction
        //     DB::rollBack();
        //     $this->DATA["remarks"] = "error";
        //     $this->DATA["message"] = print_r($e);
        // }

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
        } catch (\Exception $e) {
            DB::rollback();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = print_r($e);
        }

        return response()->json($this->DATA);
    }

    // Add this method to your StudentsController.php

    public function selectOptions($filters = null, $select = null)
    {
        // Query student_infos and join with users to get student names
        $query = DB::table('student_infos')
            ->join('users', 'student_infos.user_id', '=', 'users.id')
            ->where('student_infos.is_deleted', 0)
            ->where('users.is_deleted', 0);

        // Apply additional filters if provided
        if ($filters) {
            foreach ($filters as $filter_key => $filter_value) {
                $query->where('student_infos.' . $filter_key, $filter_value);
            }
        }

        // Define select fields
        if (!$select) {
            $select = [
                'users.uuid as _uuid',
                DB::raw("CONCAT(users.last_name, ', ', users.first_name, ' ', COALESCE(users.middle_name, '')) as name")
            ];
        }

        return $query->select($select)
            ->orderBy('users.last_name')
            ->orderBy('users.first_name')
            ->get();
    }
}
