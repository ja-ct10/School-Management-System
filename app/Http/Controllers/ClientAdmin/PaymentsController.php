<?php

namespace App\Http\Controllers\ClientAdmin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\StandardController;

use App\Models\Students;
use App\Models\NewUser;
use App\Models\User;
use App\Models\MOP;
use App\Models\EnrollmentFees;
use App\Models\Enrollments;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str; // For generating UUIDs
use Illuminate\Support\Facades\Hash;

use App\Mail\PaymentSubmitted;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;


class PaymentsController extends Controller
{
    protected $mainModel;
    protected $mainTbl;
    protected $title;

    public function __construct()
    {
        $this->title = 'Payments';
        $this->mainModel = 'App\\Models\\Payments'; // Set your model class name here
        $this->mainTbl = 'payments'; // Set your table name here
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
                "School Year",
                "Name",
                "Payments",
                "Balance",
                "Past Dues",
                // Dynamically generate "Coming Due" column for the upcoming 15th (e.g., Jun 15)
                "Coming Due (" . now()->startOfMonth()->addDays(14)->format('M d') . ")",
                "Action",
            ],
            "grade_levels" => $this->GRADE_LEVELS,
        ];

        $students = new StudentsController;
        $data["students"] = $students->selectOptions();

        $standard = new StandardController;
        $data["school_years"] = $standard->schoolYearOptions();
        foreach ($data["school_years"] as $school_year) {
            if ($school_year->is_active) {
                $data["default_school_year"] = $school_year->_uuid;
                break;
            }
        }

        $fees = new FeesController;
        $data["fees"] = $fees->selectOptions();


        return view('client-admin.payments')->with($data);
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
        $query = Enrollments::where($wheres)
            ->join("users", "enrollments.student_id", "=", "users.id")
            ->join("enrollment_fees", "enrollment_fees.enrollment_id", "=", "enrollments.id")
            ->leftJoin("payments", "payments.enrollment_fee_id", "=", "enrollment_fees.id")
            ->join("school_year", "school_year.id", "=", "enrollments.school_year_id")
            ->select([
                'users.uuid as _uuid',
                DB::raw("CONCAT(users.last_name, ', ', users.first_name) as name"),
                'enrollments.grade_level',
                'school_year.name as school_year',
                'enrollments.uuid as enrollment_uuid',
                DB::raw('COALESCE(SUM(payments.amount), 0) as total_payments'),
                DB::raw('CASE 
                    WHEN enrollment_fees.is_installment = 0 THEN enrollment_fees.amount - COALESCE(SUM(payments.amount), 0)
                    WHEN enrollment_fees.is_installment = 1 THEN (enrollment_fees.downpayment + (enrollment_fees.monthly * enrollment_fees.months)) - COALESCE(SUM(payments.amount), 0)
                    ELSE 0
                END as total_balance'),
                DB::raw('CASE 
                    WHEN
                        enrollment_fees.is_installment = 0
                        AND enrollment_fees.due_at < CURRENT_DATE
                            THEN enrollment_fees.amount - COALESCE(SUM(payments.amount), 0)
                    WHEN
                        enrollment_fees.is_installment = 1
                        AND enrollment_fees.due_at < CURRENT_DATE
                        AND ( (1 + TIMESTAMPDIFF(MONTH, enrollment_fees.due_at, CURRENT_DATE) ) * enrollment_fees.monthly ) + enrollment_fees.downpayment > COALESCE(SUM(payments.amount), 0)
                            THEN (enrollment_fees.downpayment + (enrollment_fees.monthly * ( 1 + TIMESTAMPDIFF(MONTH, enrollment_fees.due_at, CURRENT_DATE) ) )) - COALESCE(SUM(payments.amount), 0)
                    ELSE 0 
                END as past_dues'),
                DB::raw('CASE 
                    WHEN
                        enrollment_fees.is_installment = 0
                        AND enrollment_fees.due_at <= STR_TO_DATE(CONCAT(YEAR(CURDATE()), "-", MONTH(CURDATE()), "-15"), "%Y-%m-%d")
                            THEN GREATEST(enrollment_fees.amount - COALESCE(SUM(payments.amount), 0), 0)
                    WHEN
                        enrollment_fees.is_installment = 1
                        AND enrollment_fees.due_at <= STR_TO_DATE(CONCAT(YEAR(CURDATE()), "-", MONTH(CURDATE()), "-15"), "%Y-%m-%d")
                        THEN GREATEST(
                            COALESCE(
                                enrollment_fees.downpayment + 
                                (enrollment_fees.monthly * 
                                    LEAST(
                                        TIMESTAMPDIFF(MONTH, enrollment_fees.due_at, STR_TO_DATE(CONCAT(YEAR(CURDATE()), "-", MONTH(CURDATE()), "-15"), "%Y-%m-%d")) + 1,
                                        enrollment_fees.months
                                    )
                                ), 
                                0
                            ) - COALESCE(SUM(payments.amount), 0), 
                            0
                        )
                    ELSE 0
                END as coming_dues'),
            ])
            ->groupBy(
                'users.uuid',
                'users.last_name',
                'users.first_name',
                'enrollments.uuid',
                'enrollments.grade_level',
                'enrollment_fees.amount',
                'enrollment_fees.is_installment',
                'enrollment_fees.due_at',
                'enrollment_fees.due_every',
                'enrollment_fees.downpayment',
                'enrollment_fees.monthly',
                'enrollment_fees.months',
                'school_year.name',
            )
            ->orderBy("users.uuid")
            ->orderBy("enrollments.id");
        $items = $query->get();

        // dd($items);

        $results = [];
        $last_id = 0;
        $last_enrollment = "";
        $i = -1;
        foreach ($items as $item) {
            $current_id = $item["_uuid"];
            $current_enrollment = $item["enrollment_uuid"];
            if ($last_id === 0) {
                $results[] = $item;
                $last_id = $current_id;
                $last_enrollment = $current_enrollment;
                $i++;
                continue;
            }
            if ($last_id !== $current_id || $last_enrollment !== $current_enrollment) {
                $last_id = $current_id;
                $last_enrollment = $current_enrollment;
                $i++;
                $results[] = $item;
                continue;
            }
            $results[$i]["total_payments"] += $item["total_payments"];
            $results[$i]["total_balance"] += $item["total_balance"];
            $results[$i]["past_dues"] += $item["past_dues"];
            $results[$i]["coming_dues"] += $item["coming_dues"];
        }

        if (count($results) > 0) {
            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data found successfully!";
            $this->DATA["data"]["items"] = $results;
            $this->DATA["data"]["items2"] = $items;
            $this->DATA["data"]["model"] = array_search($this->mainModel, $this->MODELS);

            // Where can this be placed? JPT
            $mops = MOP::where([['is_deleted', 0], ['is_active', 1]])
                ->select(
                    'uuid as _uuid',
                    'nickname as name',
                )
                ->get();
            $this->DATA["data"]["mops"] = $mops;
        }

        return response()->json($this->DATA);
    }

    public function loadItem(Request $request)
    {
        if ($request->has('id')) {
            $wheres = [
                ["users.is_deleted", 0],
                ["enrollments.uuid", $request->id],
            ];
            $query = $this->mainModel::where($wheres)
                ->join("enrollment_fees", "enrollment_fees.id", "=", $this->mainTbl . ".enrollment_fee_id")
                ->join("mop", "mop.id", "=", $this->mainTbl . ".mop_id")
                ->join("users as creator", "creator.id", "=", $this->mainTbl . ".created_by")
                ->join("enrollments", "enrollments.id", "=", "enrollment_fees.enrollment_id")
                ->join("users", "users.id", "=", "enrollments.student_id")
                ->join("fees", "fees.id", "=", "enrollment_fees.fee_id")
                ->orderBy("payments.created_at", "desc")

                ->select(
                    $this->mainTbl . '.amount',
                    $this->mainTbl . '.created_at',
                    $this->mainTbl . '.status',
                    $this->mainTbl . '.remarks',
                    $this->mainTbl . '.proof_of_payment',
                    'mop.nickname as mop_name',
                    'creator.name as created_by',
                    'fees.name as fee_name',
                );
            $items = $query->get();

            if (count($items)) {
                $this->DATA["data"]["items"] = $items;
                $this->DATA["remarks"] = "success";
                $this->DATA["message"] = "Data found successfully!";
            }
        }

        return response()->json($this->DATA);
    }

    public function saveData(Request $request)
    {
        // Validate the request data
        $validator = Validator::make($request->all(), $this->mainModel::rules($request->id), $this->mainModel::$messages);
        if ($validator->fails()) {
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        $mop_id = MOP::where('uuid', $request->mode_of_payment)->value('id');

        $proof_of_payment_path = null;
        if ($request->hasFile('proof_of_payment')) {
            $file = $request->file('proof_of_payment');
            $filename = time() . '_' . $file->getClientOriginalName();
            $proof_of_payment_path = $file->storeAs('proof_of_payments', $filename, 'public');
        }

        try {
            DB::beginTransaction();

            foreach ($request->all() as $key => $value) {
                if (strpos($key, 'payment__') !== false) {
                    if (!$value || $value == 0) {
                        continue;
                    }
                    $enrollment_fee_id = explode('__', $key)[1];
                    $enrollment_fee_id = EnrollmentFees::where('uuid', $enrollment_fee_id)->value('id');

                    $_uuid = Str::uuid();
                    $insertData = [
                        'created_by' => Auth::id(),
                        'uuid' => $_uuid,
                        'enrollment_fee_id' => $enrollment_fee_id,
                        'amount' => $value,
                        'mop_id' => $mop_id,
                        'status' => $request->status ?? 'Pending', // Add status
                        'remarks' => $request->remarks, // Add remarks
                        'proof_of_payment' => $proof_of_payment_path, // Add proof of payment filepath
                        'is_active' => 1,
                        'is_deleted' => 0,
                    ];

                    $model = new $this->mainModel($insertData);
                    $model->save();
                }
            }

            DB::commit();
            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Payments successfully posted.";
        } catch (\Exception $e) {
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

    public function totalPayments($student_id)
    {
        $wheres = [
            ["users.id", $student_id],
            ["enrollments.is_deleted", 0],
            ["enrollment_fees.is_deleted", 0],
            ["payments.is_deleted", 0],
        ];

        $total_payments = User::where($wheres)
            ->join("enrollments", "enrollments.student_id", "=", "users.id")
            ->join("enrollment_fees", "enrollment_fees.enrollment_id", "=", "enrollments.id")
            ->leftJoin("payments", "payments.enrollment_fee_id", "=", "enrollment_fees.id")
            ->sum("payments.amount");

        return $total_payments;
    }

    /**
 * Update payment status and send email when approved
 */
    public function updateStatus(Request $request)
    {
        $validator = \Validator::make($request->all(), [
            'id' => 'required',
            'status' => 'required|in:Pending,Approved,Rejected'
        ]);

        if ($validator->fails()) {
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        try {
            DB::beginTransaction();

            $payment = $this->mainModel::where('uuid', $request->id)->first();

            if (!$payment) {
                $this->DATA["remarks"] = "error";
                $this->DATA["message"] = "Payment not found.";
                return response()->json($this->DATA);
            }

            $oldStatus = $payment->status;

            $payment->update([
                'status' => $request->status,
                'updated_by' => Auth::id()
            ]);

            // Send email ONLY when status changes to "Approved"
            if ($request->status === 'Approved' && $oldStatus !== 'Approved') {
                try {
                    // Get enrollment fee with relationships
                    $enrollmentFee = EnrollmentFees::where('id', $payment->enrollment_fee_id)
                        ->with(['fee', 'enrollment.student.studentInfo'])
                        ->first();

                    // Get parent email
                    $parentId = $enrollmentFee->enrollment->student->studentInfo->parent_user_id ?? null;
                    $parent = $parentId ? User::find($parentId) : User::find($payment->created_by);

                    if ($parent && $parent->email) {
                        $mopName = MOP::where('id', $payment->mop_id)->value('nickname');
                        $student = $enrollmentFee->enrollment->student;

                        $emailData = [
                            'parent_name' => $parent->first_name . ' ' . $parent->last_name,
                            'student_name' => $student->first_name . ' ' . $student->last_name,
                            'total_amount' => $payment->amount,
                            'payment_details' => [[
                                'fee_name' => $enrollmentFee->fee->name ?? 'Fee',
                                'amount' => $payment->amount
                            ]],
                            'mode_of_payment' => $mopName,
                            'status' => 'Approved',
                            'remarks' => $payment->remarks,
                            'date_submitted' => $payment->created_at->format('F d, Y - h:i A'),
                            'date_approved' => now()->format('F d, Y - h:i A'),
                            'has_proof' => !empty($payment->proof_of_payment),
                            'is_manual' => false
                        ];

                        Mail::to($parent->email)->send(new PaymentSubmitted($emailData));

                        \Log::info("Payment approval email sent to: {$parent->email}");
                    }
                } catch (\Exception $e) {
                    \Log::error('Failed to send payment approval email: ' . $e->getMessage());
                }
            }

            DB::commit();
            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Payment status updated to {$request->status}!";

        } catch (\Exception $e) {
            DB::rollBack();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }
}
