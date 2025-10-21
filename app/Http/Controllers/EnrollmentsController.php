<?php

namespace App\Http\Controllers;

use App\Models\Enrollments;
use App\Models\EnrollmentFees;
use App\Models\Students;
use App\Models\Fees;
use App\Models\SchoolYears;
use App\Models\User;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str; // For generating UUIDs
use Illuminate\Support\Facades\Hash;



class EnrollmentsController extends Controller
{
    protected $mainModel;
    protected $mainTbl;
    protected $title;

    public function __construct()
    {
        $this->title = 'Enrollments';
        $this->mainModel = 'App\\Models\\Enrollments'; // Set your model class name here
        $this->mainTbl = 'enrollments'; // Set your table name here
    }

    public function index()
    {
        $access = $this->validateUserAccess($this->title);
        if (!$access) {
            return redirect("forbidden", 303);
        }

        $data = [
            "access" => $access,
            "title" => $this->title,
            "card_title" => $this->title . " List",
            "ths" => [
                "ID",
                "Grade Level",
                "School Year",
                "Name",
                "Type",
                // "Parents", // Create a relationship
                "Status",
                "Action",
            ],
        ];

        $students = new StudentsController;
        $data["students"] = $students->selectOptions();

        $standard = new StandardController;
        $data["school_years"] = $standard->schoolYearOptions();
        foreach ($data["school_years"] as $school_year) {
            if ($school_year->default) {
                $data["default_school_year"] = $school_year->_uuid;
                break;
            }
        }

        $fees = new FeesController;
        $data["fees"] = $fees->selectOptions();

        $data["grade_levels"] = $this->GRADE_LEVELS;

        /* For Compact parameters */
        $grade_levels = $this->GRADE_LEVELS;

        return view('enrollments', compact('grade_levels'))->with($data);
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
            [$this->mainTbl . ".is_deleted", 0],
        ];
        $items = $this->mainModel::where($wheres)
            // ->join($this->mainTbl, $this->mainTbl . '.created_by', '=', 'users.id')
            ->join("users", $this->mainTbl . '.student_id', '=', 'users.id')
            ->join("school_year", $this->mainTbl . '.school_year_id', '=', 'school_year.id')
            ->select([
                $this->mainTbl . '.uuid AS _uuid',
                DB::raw("CONCAT(users.last_name, ', ', users.first_name) as name"),
                $this->mainTbl . '.grade_level as grade_level',
                $this->mainTbl . '.is_new as type',
                "school_year.name as school_year",
                // 'users.name',
                // DB::raw('CONCAT( users.tel_no, " | ", users.CP_no ) AS contacts'),
                // 'users.email',
                $this->mainTbl . '.is_active',
            ])/* 
            ->get() */;


        if (count($items->get()) > 0) {
            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data found successfully!";
            $this->DATA["data"]["items"] = $items->get();

            $this->DATA["data"]["model"] = array_search($this->mainModel, $this->MODELS);
        }
        $this->DATA["data"]["sql"] = $items->toSql();

        return response()->json($this->DATA);
    }

    public function loadItem(Request $request)
    {
        if ($request->has('id')) {
            $this->DATA["data"]["item"] = $this->mainModel::where($this->mainTbl . ".uuid", $request->id)
                ->join("users", $this->mainTbl . '.created_by', '=', 'users.id')
                ->join("users as u", $this->mainTbl . '.student_id', '=', 'u.id')
                ->join("school_year", $this->mainTbl . '.school_year_id', '=', 'school_year.id')
                ->select([
                    $this->mainTbl . '.uuid AS _uuid',
                    'u.uuid as student_id',
                    $this->mainTbl . '.grade_level as grade_level',
                    $this->mainTbl . '.is_new',
                    $this->mainTbl . '.is_active',
                    $this->mainTbl . '.previous_school',
                    $this->mainTbl . '.admitted_to',
                    "school_year.uuid as school_year_id"/* ,
                    "fees.uuid as fee_id" */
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
        $item = $this->mainModel::where($this->mainTbl . '.uuid', $uuid)
            ->with([
                'student',
                'student.studentInfo',
                'enrollment_fees',
                'enrollment_fees.fee',
                'school_year',
            ])
            ->first();
        return response()->json($item);
    }

    public function saveData(Request $request)
    {
        $access = $this->validateUserAccess($this->title);
        // access with less than 2 can't add or edit
        if ($access < 2) {
            return redirect('forbidden', 303);
        }
        // access 2 can't edit item, so if id has value then return
        if ($request->id && $access == 2) {
            return redirect('unauthorized', 303);
        }

        // Validate the request data
        $validator = \Validator::make($request->all(), $this->mainModel::rules($request), $this->mainModel::$messages);
        if ($validator->fails()) {
            // Validation failed
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        /* $user_id = "";
        if ($request->id) {
            $studentInfo = $this->mainModel::where('uuid', $request->id)->first();
            $user_id = $studentInfo->user->uuid;
        } */
        // Validate the request data from User
        /* $validator = \Validator::make($request->all(), NewUser::rules($user_id), NewUser::$messages);
        if ($validator->fails()) {
            // Validation failed
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        } */

        // for future, implement extra validation if parent exist/active/deleted??
        $student = User::where("uuid", $request->student_id)->first();

        $request["student_id"] = $student->id;
        //$request["student_id"] = Students::where("user_id", $request->student_id)->value("id");

        $school_year = SchoolYears::where("uuid", $request->school_year_id)->first();
        $request["school_year_id"] = $school_year->id;

        $standardData = [
            'student_id' => $request->student_id,
            'is_new' => $request->is_new,
            'previous_school' => $request->previous_school ?? null,
            'admitted_to' => $request->admitted_to ?? null,
            'school_year_id' => $request->school_year_id,
            'grade_level' => $request->grade_level,
            'fee_info_id' => 0,
            'is_active' => $request->is_active,
            'notes' => $request->notes
        ];

        $noOfFees = $request->no_of_fees ?? 0;

        $enrollmentFees = [];

        $enrollmentFeeIdsIncluded = [];

        for ($i = 0; $i < $noOfFees; $i++) {
            if ($request->input('include_fee_' . $i)) {

                $enrollmentFeeData = [];
                if ($request->input('enrollment_fee_id_' . $i)) {
                    //$model = EnrollmentFees::where('id', $request->input('enrollment_fee_id_' . $i))->firstOrFail();
                    $enrollmentFeeData["id"] = $request->input('enrollment_fee_id_' . $i);
                    //$enrollmentFeeData["enrollment_id"] = $model->enrollment_id;
                    //$enrollmentFeeData["uuid"] = $model->uuid;
                    $enrollmentFeeData["is_deleted"] = 0;
                    $enrollmentFeeData["updated_by"] = Auth::id();
                } else {
                    $enrollmentFeeData["uuid"] = Str::uuid();
                    $enrollmentFeeData["created_by"] = Auth::id();
                }

                $enrollmentFeeData["due_every"] = "15";
                //$enrollmentFeeData["enrollment_id"] = $model->id;

                $enrollmentFeeData["due_at"] = $request->input('due_date_' . $i) ?? null;
                $enrollmentFeeData["amount"] = floatval($request->input('tuition_fee_amount_' . $i));
                $enrollmentFeeData["fee_id"] = Fees::where("uuid", $request->input('fee_id_' . $i))->value("id");

                if (str_contains(strtolower($request->input('fee_name_' . $i)), "tuition")) {
                    $enrollmentFeeData["is_installment"] = $request->selectMOP;
                    $enrollmentFeeData["downpayment"] = $request->input('downpayment') ?? null;
                    $enrollmentFeeData["monthly"] = $request->input('monthly_amount') ?? null;
                    $enrollmentFeeData["months"] = $request->input('no_of_months') ?? null;
                }

                array_push($enrollmentFees, $enrollmentFeeData);
                //$enrollmentFees = new EnrollmentFees($enrollmentFeeData);
                //$enrollmentFee->save();
            }
        }

        $enrollmentFeeIdsIncluded = array_column($enrollmentFees, "id");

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

                foreach ($enrollmentFees as $key => $enrollmentFee) {
                    $enrollmentFeeModel = EnrollmentFees::where('id', $enrollmentFee['id'])->firstOrFail();
                    unset($enrollmentFee['id']);
                    $enrollmentFeeModel->update($enrollmentFee);
                }

                EnrollmentFees::where('enrollment_id', $model->id)
                    ->whereNotIn('id', $enrollmentFeeIdsIncluded)->update(
                        [
                            'is_deleted' => 1,
                            'updated_by' => Auth::id()
                        ]
                    );

                $this->DATA["message"] = "Data successfully saved in database!";
            } else {

                $exists = Enrollments::where('student_id', $standardData["student_id"])
                    ->where('school_year_id', $standardData["school_year_id"])
                    ->where('is_deleted', 0)
                    ->exists();
                if ($exists) {
                    $this->DATA["remarks"] = "error";
                    $this->DATA["message"] = "Student with this selected school year already exists.";
                    return response()->json($this->DATA);
                }

                // If ID is not present, create a new record
                $_uuid = Str::uuid();
                $insertData = [
                    'created_by' => Auth::id(),
                    'uuid' => $_uuid,
                ];

                $mergedData = array_merge($standardData, $insertData);
                $model = new $this->mainModel($mergedData);
                $model->save();

                foreach ($enrollmentFees as $key => $enrollmentFee) {
                    $enrollmentFee["enrollment_id"] = $model->id;
                    $enrollmentFee = new EnrollmentFees($enrollmentFee);
                    $enrollmentFee->save();
                }

                /* $enrollmentFee = [];
            $enrollmentFee[""] = ""; */

                $this->DATA["message"] = "Data successfully inserted in database!";

                /* for ($i = 0; $i < $noOfFees; $i++) {
                if ($request->input('include_fee_' . $i)) {

                    $enrollmentFeeData = [];
                    $enrollmentFeeData["enrollment_id"] = $model->id;
                    $enrollmentFeeData["uuid"] = Str::uuid();
                    $enrollmentFeeData["created_by"] = Auth::id();
                    $enrollmentFeeData["due_every"] = "15";

                    $enrollmentFeeData["due_at"] = $request->input('due_date_' . $i) ?? null;
                    $enrollmentFeeData["amount"] = floatval($request->input('tuition_fee_amount_' . $i));
                    $enrollmentFeeData["fee_id"] = Fees::where("uuid", $request->input('fee_id_' . $i))->value("id");

                    if (str_contains(strtolower($request->input('fee_name_' . $i)), "tuition")) {
                        $enrollmentFeeData["is_installment"] = $request->selectMOP;
                        $enrollmentFeeData["downpayment"] = $request->input('downpayment') ?? null;
                        $enrollmentFeeData["monthly"] = $request->input('monthly_amount') ?? null;
                        $enrollmentFeeData["months"] = $request->input('no_of_months') ?? null;
                    }

                    $enrollmentFee = new EnrollmentFees($enrollmentFeeData);
                    $enrollmentFee->save();
                }
            } */
            }

            $standardData["_uuid"] = $_uuid;
            $standardData["name"] = $student->last_name . ", " . $student->first_name;
            $standardData["school_year"] = $school_year->name;
            $this->DATA["data"]["item"] = array_merge($standardData, $mergedData);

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

    public function deleteData(Request $request)
    {
        DB::beginTransaction();
        try {
            // If ID is present, update an existing record
            $model = $this->mainModel::where('uuid', $request->id)->firstOrFail();

            $modelEnrollmentFee = EnrollmentFees::where('enrollment_id', $model->id);
            $modelEnrollmentFee->update([
                'is_deleted' => 1,
                'updated_by' => Auth::id(),
            ]);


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
        $this->mainModel = 'App\\Models\\User'; // Set your model class name here
        $this->mainTbl = 'users'; // Set your table name here
        $where = [];

        // Exclude deleted
        $where[] = [$this->mainTbl . '.is_deleted', 0];
        $where[] = [$this->mainTbl . '.Profile', 2]; // student profile is 2

        if ($filters) {
            foreach ($filters as $filter_key => $filter_value) {
                $where[] = [$this->mainTbl . "." . $filter_key, $filter_value];
            }
        }

        if (!$select) {
            $select = [
                $this->mainTbl . ".uuid as _uuid",
                $this->mainTbl . ".name",
            ];
        }

        return $this->mainModel::where($where)
            ->select($select)
            ->orderBy($this->mainTbl . ".name")
            ->get();
    }
}
