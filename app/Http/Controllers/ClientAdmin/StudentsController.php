<?php

namespace App\Http\Controllers\ClientAdmin;

use App\Http\Controllers\Controller;

use App\Models\Students;
//use App\Models\NewUser;
use App\Models\User;
use App\Http\Controllers\ClientAdmin\ParentsController;
use App\Models\Parents;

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
        $items = User::where('users.is_deleted', 0)
            ->where('users.Profile', 2)
            ->join($this->mainTbl, $this->mainTbl . '.user_id', '=', 'users.id')
            ->leftJoin("parent_infos", 'parent_infos.id', '=', $this->mainTbl . '.parent_user_id')
            ->leftJoin("users as parents", 'parents.id', '=', 'parent_infos.user_id')
            ->leftJoin('enrollments', function ($join) {
                $join->on('enrollments.student_id', '=', 'users.id')
                    ->where('enrollments.is_deleted', 0);
            })
            ->select([
                $this->mainTbl . '.uuid AS _uuid',
                DB::raw("CONCAT(users.last_name, ', ', users.first_name) as name"),
                DB::raw("CONCAT(parents.last_name, ', ', parents.first_name) as parent_name"),
                DB::raw('CONCAT(users.tel_no, " | ", users.cp_no) AS contacts'),
                'users.email',
                'users.is_active',
                DB::raw("COALESCE(enrollments.grade_level, 'NOT ENROLLED') AS grade_level")
            ])
            ->orderBy('users.last_name')
            ->orderBy('users.first_name')
            ->get();

        $this->DATA["remarks"] = count($items) ? "success" : "warning";
        $this->DATA["message"] = count($items) ? "Data found successfully!" : "No data found.";
        $this->DATA["data"]["items"] = $items;

        return response()->json($this->DATA);
    }

    public function loadItem(Request $request)
    {
        if (!$request->has('id')) return response()->json([]);

        $item = $this->mainModel::join("users", $this->mainTbl . '.user_id', '=', 'users.id')
            //->leftJoin("users AS parents", "parents.id", '=', $this->mainTbl . '.parent_user_id') // include parent info
            ->leftJoin("parent_infos", 'parent_infos.id', '=', $this->mainTbl . '.parent_user_id')
            ->leftJoin("users as parents", 'parents.id', '=', 'parent_infos.user_id')
            ->where($this->mainTbl . '.uuid', $request->id)
            ->select([
                $this->mainTbl . '.uuid AS _uuid',
                $this->mainTbl . '.is_active',
                $this->mainTbl . '.parent_relation_id',
                $this->mainTbl . '.gender',
                $this->mainTbl . '.date_of_birth',
                $this->mainTbl . '.address',
                $this->mainTbl . '.nationality',
                $this->mainTbl . '.religion',
                $this->mainTbl . '.lrn',
                'users.last_name',
                'users.first_name',
                'users.middle_name',
                'users.email',
                'users.tel_no',
                'users.cp_no',
                'parent_infos.uuid AS parent_user_id', // Add parent UUID
                DB::raw("CONCAT(parents.last_name, ', ', parents.first_name) AS parent_name") // Add parent name
            ])
            ->first();

        if ($item) {
            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data found successfully!";
            $this->DATA["data"]["item"] = $item;
        }

        return response()->json($this->DATA);
    }

    public function loadDetailedItem($uuid)
    {
        $user = Auth::user();

        $item = Students::where($this->mainTbl . '.uuid', $uuid)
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
        // Get user uuid for validation if updating
        $userUuid = null;
        $student = null;
        if (!empty($request->id)) {  // Changed this line
            $student = $this->mainModel::where('uuid', $request->id)->first();
            if ($student) {
                $userUuid = User::where('id', $student->user_id)->value('uuid');
            }
        }

        // Validate student info with profile = 2 (Student) and user uuid
        $validator = \Validator::make($request->all(), $this->mainModel::rules($userUuid, 2), $this->mainModel::$messages);
        if ($validator->fails()) {
            return response()->json([
                "remarks" => "warning",
                "message" => "Please review and correct the errors below.",
                "data" => ["inputErr" => $validator->errors()]
            ]);
        }

        $parentUuid = null;
        $parentName = null;
        $parentUserID = null;

        $parent = Parents::where('uuid', $request->parent_user_id)->first();
        if ($parent) {
            $parentUuid = $parent->uuid;
            $parentName = $parent->name;
            $parentUserID = $parent->id;
        }


        // Editable student-specific fields
        $studentData = [
            'parent_user_id' => $parentUserID,
            'parent_relation_id' => $request->parent_relation_id,
            'lrn' => ($request->lrn && strtoupper($request->lrn) !== 'N/A') ? $request->lrn : null,
            'gender' => $request->gender,
            'date_of_birth' => $request->date_of_birth,
            'address' => $request->address,
            'nationality' => $request->nationality,
            'religion' => $request->religion,
            'is_active' => $request->is_active,
        ];

        DB::beginTransaction();
        try {
            if (!empty($request->id)) {  // Changed this line
                // UPDATE EXISTING STUDENT
                $_uuid = $request->id;
                $student = $this->mainModel::where('uuid', $_uuid)->firstOrFail();
                $student->update(array_merge($studentData, ['updated_by' => Auth::id()]));

                // Update associated user WITHOUT touching email or username
                $user = User::where('id', $student->user_id)->firstOrFail();
                $userUpdateData = [
                    'name' => $request->first_name . " " . $request->last_name,
                    'last_name' => $request->last_name,
                    'first_name' => $request->first_name,
                    'middle_name' => $request->middle_name,
                    'tel_no' => $request->tel_no,
                    'cp_no' => $request->cp_no,
                    'Profile' => 2,
                    'is_active' => $request->is_active,
                ];
                $user->update(array_merge($userUpdateData, ['updated_by' => Auth::id()]));

                $message = "Student updated successfully!";
            } else {
                // CREATE NEW STUDENT
                $baseUsername = strtolower(preg_replace('/\s+/', '', $request->last_name) . '.' . preg_replace('/\s+/', '', $request->first_name));
                $username = $baseUsername;
                $counter = 1;
                while (User::where('username', $username)->exists()) {
                    $username = $baseUsername . $counter;
                    $counter++;
                }

                $userData = [
                    'uuid' => Str::uuid(),
                    'name' => $request->first_name . " " . $request->last_name,
                    'last_name' => $request->last_name,
                    'first_name' => $request->first_name,
                    'middle_name' => $request->middle_name,
                    'email' => $request->email,
                    'tel_no' => $request->tel_no,
                    'cp_no' => $request->cp_no,
                    'username' => $username,
                    'password' => Hash::make($username),
                    'Profile' => 2,
                    'is_active' => $request->is_active,
                    'created_by' => Auth::id(),
                ];

                $user = User::create($userData);
                $_uuid = Str::uuid();
                $this->mainModel::create(array_merge($studentData, [
                    'user_id' => $user->id,
                    'uuid' => $_uuid,
                    'created_by' => Auth::id()
                ]));

                $message = "Student added successfully!";
            }

            DB::commit();

            return response()->json([
                "remarks" => "success",
                "message" => $message,
                "data" => ['_uuid' => $_uuid] + $studentData
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                "remarks" => "error",
                "message" => $e->getMessage(),
                "data" => []
            ]);
        }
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
                'student_infos.uuid as _uuid',
                DB::raw("CONCAT(users.last_name, ', ', users.first_name, ' ', COALESCE(users.middle_name, '')) as name")
            ];
        }

        return $query->select($select)
            ->orderBy('users.last_name')
            ->orderBy('users.first_name')
            ->get();
    }
}
