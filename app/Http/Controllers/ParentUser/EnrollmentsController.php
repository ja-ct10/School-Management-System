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


public function loadItems(Request $request)
    {
        $parentId = Auth::id();

        /* $items = Enrollments::with([
            'student.user:id,first_name,last_name', // Load specific fields from the user table
            'school_year'
        ])
            ->whereHas('student', function ($q) use ($parentId) {
                $q->where('parent_user_id', $parentId);
            })
            ->where('is_deleted', 0); */

        $items = Enrollments::with([
            'student.user:id,first_name,last_name',
            'school_year'
        ])
            ->whereHas('student', function ($q) use ($parentId) {
                $q->whereHas('parent', function ($q2) use ($parentId) {
                    $q2->where('user_id', $parentId);
                });
            })
            ->where('is_deleted', 0);
        //->get();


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
                'student.user',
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
        $request->merge(['status' => "Pending"]);

        $validator = \Validator::make(
            $request->all(),
            $this->mainModel::rules($request),
            $this->mainModel::$messages
        );

        if ($validator->fails()) {
            return response()->json([
                'remarks' => 'warning',
                'message' => 'Please check fields.',
                'data' => ['inputErr' => $validator->errors()]
            ]);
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
            'is_active' => $request->is_active ?? 1,
            'status' => $request->status ?? 'Pending',
            'remarks' => $request->remarks ?? null,
            'notes' => $request->notes ?? null,
        ];

        // 🔥 Capture files actually passed in the request
        $filesInRequest = [];
        $singleFiles = [
            'birth_certificate',
            'good_moral',
            'report_card',
            'kinder_completion_certificate'
        ];
        foreach ($singleFiles as $input) {
            if ($request->hasFile($input)) {
                $filesInRequest[$input] = $request->file($input)->getClientOriginalName();
            }
        }
        if ($request->hasFile('other_documents')) {
            $filesInRequest['other_documents'] = [];
            foreach ($request->file('other_documents') as $file) {
                $filesInRequest['other_documents'][] = $file->getClientOriginalName();
            }
        }

        try {
            DB::beginTransaction();

            if ($request->has('id') && $request->id) {
                $_uuid = $request->id;
                $model = $this->mainModel::where('uuid', $_uuid)->firstOrFail();
                $mergedData = array_merge($standardData, ['updated_by' => Auth::id()]);
                $model->update($mergedData);
                $this->DATA["message"] = "Data successfully updated!";
            } else {
                $exists = Enrollments::where('student_id', $standardData["student_id"])
                    ->where('school_year_id', $standardData["school_year_id"])
                    ->where('is_deleted', 0)
                    ->exists();

                if ($exists) {
                    return response()->json([
                        'remarks' => 'error',
                        'message' => 'Student with this selected school year already exists.',
                        'data' => []
                    ]);
                }

                $_uuid = Str::uuid();
                $model = new $this->mainModel(array_merge($standardData, [
                    'created_by' => Auth::id(),
                    'uuid' => $_uuid,
                ]));
                $model->save();

                // Optional: send email
                try {
                    $parentEmail = Auth::user()->email;
                    if ($parentEmail) {
                        $enrollment = $this->mainModel::where('uuid', $_uuid)
                            ->with(['student', 'school_year'])
                            ->first();
                        Mail::to($parentEmail)->send(new EnrollmentSubmitted($enrollment));
                        $this->DATA["message"] = "Data successfully inserted! Confirmation email sent.";
                    } else {
                        $this->DATA["message"] = "Data successfully inserted!";
                    }
                } catch (\Exception $e) {
                    \Log::error('Failed to send enrollment email: ' . $e->getMessage());
                }
            }

            // 🔥 Handle uploaded files
            $docMapping = [
                'birth_certificate' => 'psa_birth_certificate',
                'good_moral' => 'good_moral_certificate',
                'report_card' => 'form_138',
                'kinder_completion_certificate' => 'kinder_completion_certificate'
            ];

            foreach ($docMapping as $input => $docType) {
                if ($request->hasFile($input)) {
                    $file = $request->file($input);
                    $fileName = now()->format('Y-m-d-H-i-s') . '-' . $docType . '.' . $file->getClientOriginalExtension();
                    $filePath = $file->storeAs('documents', $fileName, 'public');

                    Document::updateOrCreate(
                        ['enrollment_id' => $model->id, 'document_type' => $docType],
                        ['file_path' => $filePath]
                    );
                }
            }

            if ($request->hasFile('other_documents')) {
                foreach ($request->file('other_documents') as $index => $file) {
                    $fileName = now()->format('Y-m-d-H-i-s') . '-other-' . $index . '.' . $file->getClientOriginalExtension();
                    $filePath = $file->storeAs('documents', $fileName, 'public');

                    Document::create([
                        'enrollment_id' => $model->id,
                        'document_type' => 'other',
                        'file_path' => $filePath
                    ]);
                }
            }

            DB::commit();
            $this->DATA["remarks"] = "success";

            // 🔥 Include files in request in response for debugging
            $this->DATA["files_in_request"] = $filesInRequest;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }




    public function uploadDocument(Request $request)
    {
        // Validate the request
        $validator = Validator::make($request->all(), [
            'document' => 'required|max:2048',
            'document_type' => 'required|string',
        ]);

        // If validation fails, return the error
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        // Retrieve the uploaded file and document type
        $file = $request->file('document');
        $documentType = $request->input('document_type');

        // Generate a unique file name based on the current timestamp and document type
        $fileName = now()->format('Y-m-d-H-i') . '-' . $documentType . '.' . $file->getClientOriginalExtension();

        // Store the file in the 'documents' directory in public storage
        $filePath = $file->storeAs('documents', $fileName, 'public');

        // Return the file path in the response
        return response()->json([
            'success' => true,
            'file_path' => $filePath,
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
