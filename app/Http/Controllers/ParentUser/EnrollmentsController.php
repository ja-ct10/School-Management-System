<?php

namespace App\Http\Controllers\ParentUser;

use App\Http\Controllers\Controller;
use App\Http\Controllers\StandardController;
use App\Models\Enrollments;
use App\Models\EnrollmentFees;
use App\Models\Students;
use App\Models\Fees;
use App\Models\SchoolYears;
use App\Models\User;
use App\Models\Document;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str; // For generating UUIDs
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

use App\Mail\EnrollmentSubmitted;
use Illuminate\Support\Facades\Mail;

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
        /* $access = $this->validateUserAccess($this->title);
        if (!$access) {
             return redirect("forbidden", 303);
        }*/
        $data = [
            //"access" => $access,
            "title" => $this->title,
            "card_title" => $this->title . " List",
            "ths" => [
                "uuid",  // "ID",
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
        return view('parent.enrollments', compact('grade_levels'))->with($data);
    }
    public function minData(Request $request)
    {
        $this->DATA["data"]["items"] = $this->mainModel::where('is_deleted', 0)
            ->select(
                $this->mainTbl . '.id as _uuid',
                $this->mainTbl . '.name',
                $this->mainTbl . '.status',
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
        $parentId = Auth::id();

        $items = Enrollments::with([
            'student.user',      // student_infos → user (for student name)
            'school_year'
        ])
            ->whereHas('student', function ($q) use ($parentId) {
                $q->where('parent_user_id', $parentId);
            })
            ->where('is_deleted', 0);

        // ===== REQUEST-BASED FILTERS =====
        if ($request->filled('grade_level')) {
            $items->where('grade_level', $request->grade_level);
        }

        if ($request->filled('school_year_id')) {
            $schoolYear = SchoolYears::where('uuid', $request->school_year_id)->first();
            if ($schoolYear) {
                $items->where('school_year_id', $schoolYear->id);
            }
        }

        if ($request->filled('student_name')) {
            $searchTerm = '%' . $request->student_name . '%';
            $items->whereHas('student.user', function ($q) use ($searchTerm) {
                $q->where(DB::raw("CONCAT(last_name, ', ', first_name)"), 'LIKE', $searchTerm);
            });
        }

        if ($request->filled('type')) {
            $items->where('is_new', $request->type);
        }

        if ($request->filled('status')) {
            $items->where('is_active', $request->status);
        }
        // ===== END FILTERS =====

        // Execute the query
        $result = $items->get();

        if ($result->count() > 0) {
            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data found successfully!";
            $this->DATA["data"]["items"] = $result;
        } else {
            $this->DATA["remarks"] = "empty";
            $this->DATA["message"] = "No data found.";
            $this->DATA["data"]["items"] = [];
        }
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
                    $this->mainTbl . '.status',
                    $this->mainTbl . '.remarks',
                    $this->mainTbl . '.notes',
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
                //'student.studentInfo',
                'enrollment_fees',
                'enrollment_fees.fee',
                'school_year',
                'documents'
            ])
            ->first();
        return response()->json($item);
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
        $request->merge(['status' => "Pending"]);
        $validator = \Validator::make($request->all(), $this->mainModel::rules($request), $this->mainModel::$messages);
        if ($validator->fails()) {
            // Validation failed
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        $student = Students::where("uuid", $request->student_id)->first();

        $request["student_id"] = $student->id;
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
            'status' => $request->status ?? 'Pending',
            'remarks' => $request->remarks ?? null,
            'notes' => $request->notes ?? null,
        ];
        try {
            DB::beginTransaction();
            if ($request->has('id') && $request->id) {
                $_uuid = $request->id;
                $model = $this->mainModel::where('uuid', $_uuid)->firstOrFail();
                $updateData = [
                    'updated_by' => Auth::id(),
                ];
                $mergedData = array_merge($standardData, $updateData);
                $model->update($mergedData);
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
                $_uuid = Str::uuid();
                $insertData = [
                    'created_by' => Auth::id(),
                    'uuid' => $_uuid,
                ];
                $mergedData = array_merge($standardData, $insertData);
                $model = new $this->mainModel($mergedData);
                $model->save();

                // Load the enrollment with relationships for the email
                $enrollment = $this->mainModel::where('uuid', $_uuid)
                    ->with(['student', 'school_year'])
                    ->first();

                // Send confirmation email to parent
                try {
                    $parentEmail = Auth::user()->email;
                    if ($parentEmail) {
                        Mail::to($parentEmail)->send(new EnrollmentSubmitted($enrollment));
                        $this->DATA["message"] = "Data successfully inserted in database! Confirmation email sent.";
                    } else {
                        $this->DATA["message"] = "Data successfully inserted in database!";
                    }
                } catch (\Exception $e) {
                    // Log the error but don't stop the enrollment process
                    \Log::error('Failed to send enrollment email: ' . $e->getMessage());
                    $this->DATA["message"] = "Data successfully inserted in database!";
                }
            }
            // Handle document paths
            $documentTypes = ['psa_birth_certificate', 'form_138', 'good_moral_certificate', 'kinder_completion_certificate'];
            foreach ($documentTypes as $docType) {
                if ($request->has($docType . '_path') && $request->input($docType . '_path')) {
                    Document::updateOrCreate(
                        [
                            'enrollment_id' => $model->id,
                            'document_type' => $docType,
                        ],
                        [
                            'file_path' => $request->input($docType . '_path'),
                        ]
                    );
                }
            }
            $standardData["_uuid"] = $_uuid;
            $standardData["name"] = $student->last_name . ", " . $student->first_name;
            $standardData["school_year"] = $school_year->name;
            $this->DATA["data"]["item"] = array_merge($standardData, $mergedData);
            DB::commit();
            $this->DATA["remarks"] = "success";
        } catch (\Exception $e) {
            DB::rollBack();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }
        return response()->json($this->DATA);
    }
    public function uploadDocument(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'document' => 'required|max:2048',
            'enrollment_id' => 'required|string',
            'document_type' => 'required|string',
        ]);
        $validator->sometimes('enrollment_id', Rule::exists('enrollments', 'uuid'), function ($input) {
            return !empty($input->enrollment_id);
        });
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }
        $file = $request->file('document');
        $enrollmentId = $request->input('enrollment_id');
        $documentType = $request->input('document_type');

        // Find the enrollment by UUID
        $enrollment = Enrollments::where('uuid', $enrollmentId)->firstOrFail();

        // Store the file
        $filePath = $file->store('documents/' . $enrollmentId, 'public');

        // Create the document record
        $document = Document::create([
            'enrollment_id' => $enrollment->id,
            'document_type' => $documentType,
            'file_path' => $filePath,
            'file_size' => $file->getSize(),
        ]);

        return response()->json([
            'success' => true,
            'document' => $document,
            'message' => 'Document uploaded successfully.'
        ]);
    }
    public function deleteData(Request $request)
    {
        DB::beginTransaction();
        try {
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
            $this->DATA["message"] = $e->getMessage();
        }
        return response()->json($this->DATA);
    }
    public function deleteDocument($id)
    {
        try {
            $document = Document::findOrFail($id);
            Storage::disk('public')->delete($document->file_path);
            $document->delete();

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Document deleted successfully.";
        } catch (\Exception $e) {
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = "Failed to delete document.";
        }

        return response()->json($this->DATA);
    }
    public function selectOptions($filters = null, $select = null)
    {
        $this->mainModel = 'App\\Models\\User'; // Set your model class name here
        $this->mainTbl = 'users'; // Set your table name here
        $where = [];
        $where[] = [$this->mainTbl . '.is_deleted', 0];
        $where[] = [$this->mainTbl . '.Profile', 2];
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

    public function getFilteredStudentsForModal(Request $request)
    {
        try {
            $query = User::where('users.is_deleted', 0)
                ->where('users.Profile', 2)
                ->join('student_infos', 'users.id', '=', 'student_infos.user_id')
                ->where('student_infos.parent_user_id', Auth::id());

            // Filter by student name (search)
            if ($request->filled('student_name')) {
                $searchTerm = '%' . $request->student_name . '%';
                $query->where(function ($q) use ($searchTerm) {
                    $q->where(DB::raw("CONCAT(users.last_name, ', ', users.first_name)"), 'LIKE', $searchTerm)
                        ->orWhere('users.first_name', 'LIKE', $searchTerm)
                        ->orWhere('users.last_name', 'LIKE', $searchTerm);
                });
            }

            // Filter by grade level (if students have grade level in their enrollments)
            if ($request->filled('grade_level')) {
                $query->whereHas('enrollments', function ($q) use ($request) {
                    $q->where('grade_level', $request->grade_level)
                        ->where('is_deleted', 0);
                });
            }

            // Filter by school year
            if ($request->filled('school_year_id')) {
                $schoolYear = SchoolYears::where('uuid', $request->school_year_id)->first();
                if ($schoolYear) {
                    $query->whereHas('enrollments', function ($q) use ($schoolYear) {
                        $q->where('school_year_id', $schoolYear->id)
                            ->where('is_deleted', 0);
                    });
                }
            }

            // Filter by enrollment type (new/old student)
            if ($request->filled('type')) {
                $query->whereHas('enrollments', function ($q) use ($request) {
                    $q->where('is_new', $request->type)
                        ->where('is_deleted', 0);
                });
            }

            // Filter by enrollment status
            if ($request->filled('status')) {
                $query->whereHas('enrollments', function ($q) use ($request) {
                    $q->where('is_active', $request->status)
                        ->where('is_deleted', 0);
                });
            }

            $students = $query->select([
                'users.uuid as _uuid',
                DB::raw("CONCAT(users.last_name, ', ', users.first_name) as name")
            ])
                ->orderBy('users.last_name')
                ->orderBy('users.first_name')
                ->get();

            return response()->json([
                'remarks' => 'success',
                'message' => 'Students filtered successfully',
                'data' => [
                    'students' => $students,
                    'count' => $students->count()
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'remarks' => 'error',
                'message' => 'Error filtering students: ' . $e->getMessage(),
                'data' => ['students' => []]
            ], 500);
        }
    }

    public function getAvailableGradeLevels(Request $request)
    {
        try {
            $schoolYearId = null;

            // If school year filter is provided, get the actual ID
            if ($request->filled('school_year_id')) {
                $schoolYear = SchoolYears::where('uuid', $request->school_year_id)->first();
                if ($schoolYear) {
                    $schoolYearId = $schoolYear->id;
                }
            }

            // Get distinct grade levels for students belonging to the logged-in parent
            $query = Enrollments::where('enrollments.is_deleted', 0)
                ->join('users', 'enrollments.student_id', '=', 'users.id')
                ->join('student_infos', 'users.id', '=', 'student_infos.user_id')
                ->where('student_infos.parent_user_id', Auth::id())
                ->where('users.is_deleted', 0)
                ->where('users.Profile', 2);

            // If school year is specified, filter by it
            if ($schoolYearId) {
                $query->where('enrollments.school_year_id', $schoolYearId);
            }

            $gradeLevels = $query->distinct()
                ->pluck('enrollments.grade_level')
                ->toArray();

            // Filter the GRADE_LEVELS array to only include available ones
            $availableGradeLevels = array_filter($this->GRADE_LEVELS, function ($gradeLevel) use ($gradeLevels) {
                return in_array($gradeLevel['value'], $gradeLevels);
            });

            return response()->json([
                'remarks' => 'success',
                'message' => 'Available grade levels retrieved successfully',
                'data' => [
                    'grade_levels' => array_values($availableGradeLevels),
                    'count' => count($availableGradeLevels)
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'remarks' => 'error',
                'message' => 'Error getting grade levels: ' . $e->getMessage(),
                'data' => ['grade_levels' => []]
            ], 500);
        }
    }
}
