<?php

namespace App\Http\Controllers\ParentUser;

use App\Http\Controllers\Controller;

use App\Models\Students;
use App\Models\NewUser;
use App\Models\User;
use App\Models\Parents;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class StudentsController extends Controller
{
    protected $mainModel;
    protected $mainTbl;
    protected $title;

    public function __construct()
    {
        $this->title = 'Students';
        $this->mainModel = 'App\\Models\\Students';
        $this->mainTbl = 'student_infos';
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
                "Parents/Guardian",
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
            ->where('parent_user_id', $user->id)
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
            ['parents.id', $user->id],
        ];

        $items = User::where($wheres)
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

        if (!$request->has('id')) {
            return response()->json([
                "remarks" => "error",
                "message" => "No ID provided",
                "data" => []
            ]);
        }

        $item = $this->mainModel::where($this->mainTbl . ".uuid", $request->id)
            //->where($this->mainTbl . '.parent_user_id', $user->id)
            ->join("users", $this->mainTbl . '.user_id', '=', 'users.id')
            ->leftJoin("parent_infos", 'parent_infos.id', '=', $this->mainTbl . '.parent_user_id')
            ->leftJoin("users as parents", 'parents.id', '=', 'parent_infos.user_id')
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
                'parents.uuid AS parent_user_id',
                DB::raw("CONCAT(parents.last_name, ', ', parents.first_name) AS parent_name")
            ])
            ->first();

        if ($item) {
            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data found successfully!";
            $this->DATA["data"]["item"] = $item;
        } else {
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "No data found!";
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
            return response()->json(['error' => 'Student not found or unauthorized', 'uuid' => $uuid], 404);
        }

        return response()->json($item);
    }

    public function getLatestEnrollment($uuid)
    {
        $user = Auth::user();

        $item = Students::where($this->mainTbl . '.uuid', $uuid)
            ->where($this->mainTbl . '.parent_user_id', $user->id)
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

        // If updating, check ownership
        $userUuid = null;
        $student = null;

        $parentUserID = null;
        $parentUuid = null;
        $parentName = null;

        $parent = Parents::where('user_id', $user->id)->first();
        if ($parent) {
            $parentUuid = $parent->uuid;
            $parentName = $parent->name;
            $parentUserID = $parent->id;
        }

        if (!empty($request->id)) {
            $student = $this->mainModel::where('uuid', $request->id)->first();

            if (!$student) {
                return response()->json([
                    "remarks" => "error",
                    "message" => "Student not found or you don't have permission to edit.",
                    "data" => []
                ]);
            }
        }

        // Validation
        $userUuid = $student ? $student->user->uuid : null;
        $validator = Validator::make($request->all(), $this->mainModel::rules($userUuid, 2), $this->mainModel::$messages);
        if ($validator->fails()) {
            return response()->json([
                "remarks" => "warning",
                "message" => "Please review and correct the errors below.",
                "data" => ["inputErr" => $validator->errors()]
            ]);
        }


        // Student editable fields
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
            if ($student) {
                // UPDATE
                $student->update(array_merge($studentData, ['updated_by' => $user->id]));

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
                $student->user->update(array_merge($userUpdateData, ['updated_by' => $user->id]));

                $message = "Student updated successfully!";
                $_uuid = $student->uuid;
            } else {
                // CREATE
                $baseUsername = strtolower(preg_replace('/\s+/', '', $request->last_name) . '.' . preg_replace('/\s+/', '', $request->first_name));
                $username = $baseUsername;
                $counter = 1;
                while (User::where('username', $username)->exists()) {
                    $username = $baseUsername . $counter++;
                }

                $userRecord = User::create([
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
                    'created_by' => $user->id,
                ]);

                $_uuid = Str::uuid();
                $this->mainModel::create(array_merge($studentData, [
                    'user_id' => $userRecord->id,
                    'uuid' => $_uuid,
                    'created_by' => $user->id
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

    // deleteData() method REMOVED as requested

    public function selectOptions($filters = null, $select = null)
    {
        $user = Auth::user();
        $this->mainModel = 'App\\Models\\User';
        $this->mainTbl = 'users';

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
                "student_infos.uuid as _uuid",
                DB::raw("CONCAT(users.last_name, ', ', users.first_name) as name"),
            ];
        }

        return $this->mainModel::where($where)
            ->join('student_infos', 'student_infos.user_id', '=', 'users.id')
            ->leftJoin("parent_infos", 'parent_infos.id', '=', 'student_infos.parent_user_id')
            ->leftJoin("users as parents", 'parents.id', '=', 'parent_infos.user_id')
            ->where('parents.id', $user->id)
            ->select($select)
            ->orderBy($this->mainTbl . ".last_name")
            ->orderBy($this->mainTbl . ".first_name")
            ->get();
    }
}
