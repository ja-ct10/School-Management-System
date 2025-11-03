<?php

namespace App\Http\Controllers\ParentUser;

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
        $data = [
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

        $parents = new ParentsController;
        $data["parents"] = $parents->selectOptions();

        return view('parent.students')->with($data);
    }

    public function minData(Request $request)
    {
        $user = Auth::user();
        
        $this->DATA["data"]["items"] = $this->mainModel::where('is_deleted', 0)
            ->where('parent_user_id', $user->id) // ✅ Filter by logged-in parent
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
        $user = Auth::user();
        
        $wheres = [
            ["users.is_deleted", 0],
            ["users.Profile", 2],
            [$this->mainTbl . '.parent_user_id', $user->id], // ✅ Always filter by logged-in parent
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
            ->orderBy('users.last_name')
            ->orderBy('users.first_name')
            ->get();

        if ($items->count() > 0) {
            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data found successfully!";
            $this->DATA["data"]["items"] = $items;
            $this->DATA["data"]["tbl"] = array_search($this->mainModel, $this->MODELS);
        } else {
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "No students found for this parent.";
            $this->DATA["data"]["items"] = [];
        }

        return response()->json($this->DATA);
    }

    public function loadItem(Request $request)
    {
        $user = Auth::user();
        
        if ($request->has('id')) {
            $this->DATA["data"]["item"] = $this->mainModel::where($this->mainTbl . ".uuid", $request->id)
                ->where($this->mainTbl . '.parent_user_id', $user->id) // ✅ Security: Ensure parent owns this student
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
            } else {
                $this->DATA["remarks"] = "warning";
                $this->DATA["message"] = "No data found!";
            }
        }

        return response()->json($this->DATA);
    }

    public function loadDetailedItem($uuid)
    {
        $user = Auth::user();
        
        $item = Students::where($this->mainTbl . '.uuid', $uuid)
            ->where($this->mainTbl . '.parent_user_id', $user->id) // ✅ Security check
            ->with([
                'parent',
                'user',
                'enrollments'
            ])
            ->first();
            
        if (!$item) {
            return response()->json(['error' => 'Student not found or unauthorized'], 404);
        }
        
        return response()->json($item);
    }

    public function getLatestEnrollment($uuid)
    {
        $user = Auth::user();
        
        $item = Students::where($this->mainTbl . '.uuid', $uuid)
            ->where($this->mainTbl . '.parent_user_id', $user->id) // ✅ Security check
            ->with([
                'parent',
                'user',
                'enrollments'
            ])
            ->first();
            
        if (!$item) {
            return response()->json(['error' => 'Student not found or unauthorized'], 404);
        }
        
        return response()->json($item->enrollments()->orderBy('id', 'desc')->first());
    }

    public function saveData(Request $request)
    {
        $user = Auth::user();
        // Validate the request data
        $validator = \Validator::make($request->all(), $this->mainModel::rules($request->id), $this->mainModel::$messages);
        if ($validator->fails()) {
            // Validation failed
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        $user_id = "";
        if ($request->id) {
            $studentInfo = $this->mainModel::where('uuid', $request->id)
                ->where('parent_user_id', $user->id)
                ->first();

            if (!$studentInfo) {
                $this->DATA["remarks"] = "error";
                $this->DATA["message"] = "Student not found or you don't have permission to edit.";
                return response()->json($this->DATA);
            }
            
            $user_id = $studentInfo->user->uuid;
        }
        // Validate the request data from User
        $validator = \Validator::make($request->all(), NewUser::rules($user_id), NewUser::$messages);
        if ($validator->fails()) {
            // Validation failed
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        $parent_user_id = $user->id;

        $standardData = [
            'parent_user_id' => $parent_user_id,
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
        DB::beginTransaction();
        try {
            if ($request->has('id') && $request->id) {
                $_uuid = $request->id;
                $model = $this->mainModel::where('uuid', $_uuid)
                    ->where('parent_user_id', $user->id) // ✅ Double-check ownership
                    ->firstOrFail();
                    
                $updateData = ['updated_by' => Auth::id()];
                $mergedData = array_merge($standardData, $updateData);
                $model->update($mergedData);

                $user_record = NewUser::where('id', $model->user_id)->firstOrFail();
                $mergedData = array_merge($userData, $updateData);
                $user_record->update($mergedData);

                $this->DATA["message"] = "Data successfully saved in database!";
            } else {
                $_uuid = Str::uuid();
                $insertData = [
                    'created_by' => Auth::id(),
                    'uuid' => $_uuid,
                ];

                $userData["password"] = Hash::make($request->username);
                $mergedData = array_merge($userData, $insertData);
                $user_record = new NewUser($mergedData);
                $user_record->save();
                $insertData["user_id"] = $user_record->id;

                $mergedData = array_merge($standardData, $insertData);
                $model = new $this->mainModel($mergedData);
                $model->save();

                $this->DATA["message"] = "Data successfully inserted in database!";
            }
            
            $standardData["_uuid"] = $_uuid;
            $this->DATA["data"]["item"] = array_merge($standardData, $userData);

            DB::commit();
            $this->DATA["remarks"] = "success";
        } catch (\Exception $e) {
            DB::rollBack();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = print_r($e);
        }

        return response()->json($this->DATA);
    }

    public function deleteData(Request $request)
    {
        $user = Auth::user();

        DB::beginTransaction();
        try {
            // If ID is present, update an existing record
            $model = $this->mainModel::where('uuid', $request->id)
                ->where('parent_user_id', $user->id)
                ->firstOrFail();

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

    public function selectOptions($filters = null, $select = null)
    {
        $user = Auth::user();
        $this->mainModel = 'App\\Models\\User'; // Set your model class name here
        $this->mainTbl = 'users'; // Set your table name here

        $where = [
            [$this->mainTbl . '.is_deleted', 0],
            [$this->mainTbl . '.Profile', 2],
        ];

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
            ->join('student_infos', 'student_infos.user_id', '=', 'users.id')
            ->where('student_infos.parent_user_id', $user->id) // ✅ Filter by parent
            ->select($select)
            ->orderBy($this->mainTbl . ".last_name")
            ->orderBy($this->mainTbl . ".first_name")
            ->get();
    }
}
