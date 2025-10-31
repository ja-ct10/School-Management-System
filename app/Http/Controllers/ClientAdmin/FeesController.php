<?php

namespace App\Http\Controllers\ClientAdmin;

use App\Http\Controllers\Controller;

use App\Models\Fees;
use App\Models\FeeInstallments;
use App\Models\User;
use App\Models\Enrollments;
use App\Models\Parents;
use App\Models\SchoolYears;
use Carbon\Carbon;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str; // For generating UUIDs
use Illuminate\Support\Facades\Hash;

class FeesController extends Controller
{
    protected $mainModel;
    protected $mainTbl;
    protected $title;

    public function __construct()
    {
        $this->title = 'Fees';
        $this->mainModel = 'App\\Models\\Fees'; // Set your model class name here
        $this->mainTbl = 'fees'; // Set your table name here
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
                "Amount",
                // "Installments",
                "Status",
                "Action",
            ],
            "grade_levels" => $this->GRADE_LEVELS,
            "downpayments" => $this->DOWNPAYMENTS,
        ];

        return view('client-admin.fees')->with($data);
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
            [$this->mainTbl . ".is_deleted", 0],
        ];
        $items = $this->mainModel::where($wheres)
            ->select([
                $this->mainTbl . '.uuid AS _uuid',
                $this->mainTbl . '.name',
                $this->mainTbl . '.amount',
                $this->mainTbl . '.grade_level',
                $this->mainTbl . '.is_active',
            ])
            ->get();

        if (count($items) > 0) {
            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data found successfully!";
            $this->DATA["data"]["items"] = $items;
            $this->DATA["data"]["model"] = array_search($this->mainModel, $this->MODELS);
        }

        return response()->json($this->DATA);
    }

    public function loadItem(Request $request)
    {
        if ($request->has('id')) {
            $fee = $this->mainModel::where($this->mainTbl . ".uuid", $request->id)
                ->leftJoin("fee_installments", $this->mainTbl . '.id', '=', 'fee_installments.id')
                ->select([
                    $this->mainTbl . '.id',
                    $this->mainTbl . '.uuid AS _uuid',
                    $this->mainTbl . '.name',
                    $this->mainTbl . '.amount',
                    $this->mainTbl . '.grade_level',
                    $this->mainTbl . '.discount_type',
                    $this->mainTbl . '.discount_value',

                    $this->mainTbl . '.is_active',
                ])
                ->first();

            $installments = FeeInstallments::where([
                ["fee_id", $fee->id],
                ["is_deleted", 0],
                // ["monthly", ">", 0]
            ])
                ->select([
                    'uuid as _uuid',
                    'downpayment',
                    'monthly',
                    'months',
                ])
                ->get();

            if ($fee) {
                $this->DATA["data"]["item"] = $fee;
                $this->DATA["data"]["item"]["installments"] = $installments;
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
        $validator = \Validator::make($request->all(), $this->mainModel::rules($request->id, $request->grade_level), $this->mainModel::$messages);
        if ($validator->fails()) {
            // Validation failed
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        $standardData = [
            'name' => $request->name,
            'amount' => $request->amount,
            'grade_level' => $request->grade_level,
            'discount_type' => $request->discount_type,
            'discount_value' => $request->discount_value,

            'is_active' => $request->is_active,
        ];

        $installmentCount = 0;
        if ($request->has("downpayments")) {
            $installmentCount = count($request->downpayments);
            $installmentData = [];
        }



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

                for ($i = 0; $i < $installmentCount; $i++) {
                    $installmentData[] = [
                        'downpayment' => $request->downpayments[$i],
                        'monthly' => $request->monthlies[$i],
                        'months' => $request->months[$i],
                        'is_active' => $request->is_active,
                    ];
                    $installment = FeeInstallments::where('uuid', $request->installment_ids[$i])->firstOrFail();
                    $mergedData = array_merge($installmentData[$i], $updateData);
                    $installment->update($mergedData);
                }

                $this->DATA["message"] = "Data successfully saved in database!";
            } else {
                // If ID is not present, create a new record
                $_uuid = Str::uuid();
                $insertData = [
                    'created_by' => Auth::id(),
                    'uuid' => $_uuid,
                ];

                $mergedData = array_merge($standardData, $insertData);
                $model = new $this->mainModel($mergedData);
                $model->save();

                for ($i = 0; $i < $installmentCount; $i++) {
                    $_uuid_installment = Str::uuid();
                    $insertData = [
                        'created_by' => Auth::id(),
                        'uuid' => $_uuid_installment,
                        'fee_id' => $model->id,
                    ];
                    $installmentData[] = [
                        'downpayment' => $request->downpayments[$i],
                        'monthly' => $request->monthlies[$i],
                        'months' => $request->months[$i],
                        'is_active' => $request->is_active,
                    ];
                    $mergedData = array_merge($installmentData[$i], $insertData);
                    $installment = new FeeInstallments($mergedData);
                    $installment->save();
                }

                $this->DATA["message"] = "Data successfully inserted in database!";
            }
            $standardData["_uuid"] = $_uuid;
            $this->DATA["data"]["item"] = array_merge($standardData);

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

    public function selectOptions2(Request $request)
    {
        $filters = null;
        $select = null;
        if (isset($request["grade_level"])) {
            $filters["grade_level"] = $request["grade_level"];
        }
        $where = [];

        // Exclude deleted
        $where[] = [$this->mainTbl . '.is_deleted', 0];

        if ($filters) {
            foreach ($filters as $filter_key => $filter_value) {
                $where[] = [$this->mainTbl . "." . $filter_key, $filter_value];
            }
        }

        if (!$select) {
            $select = [
                $this->mainTbl . ".uuid as _uuid",
                $this->mainTbl . ".name",
                $this->mainTbl . ".grade_level",
                $this->mainTbl . ".amount as fee",
            ];
        }

        return $this->mainModel::where($where)
            ->select($select)
            ->orderBy($this->mainTbl . ".name")
            ->get();
    }

    public function selectOptions($filters = null, $select = null)
    {
        $where = [];

        // Exclude deleted
        $where[] = [$this->mainTbl . '.is_deleted', 0];
        $where[] = [$this->mainTbl . '.name', "tuition fee"];

        if ($filters) {
            foreach ($filters as $filter_key => $filter_value) {
                $where[] = [$this->mainTbl . "." . $filter_key, $filter_value];
            }
        }

        if (!$select) {
            $select = [
                $this->mainTbl . ".uuid as _uuid",
                $this->mainTbl . ".name",
                $this->mainTbl . ".grade_level",
            ];
        }

        return $this->mainModel::where($where)
            ->select($select)
            ->orderBy($this->mainTbl . ".name")
            ->get();
    }

    public function parent(Request $request)
    {
        if ($request->has("parent_id") && $request->parent_id) {
            $parent_id = Parents::where("uuid", $request->parent_id)->value("user_id");
            $school_year_id = SchoolYears::where("uuid", $request->school_year)->value("id");

            $wheres = [
                ["enrollments.is_deleted", 0],
                ["enrollments.school_year_id", $school_year_id],
                ["parent_infos.user_id", $parent_id]
            ];

            $enrollments = Enrollments::where($wheres)
                ->join("student_infos", "student_infos.user_id", "=", "enrollments.student_id")
                ->join("parent_infos", "parent_infos.user_id", "=", "student_infos.parent_user_id")
                ->join("users", "users.id", "=", "student_infos.user_id")
                ->pluck("users.uuid")
                ->toArray();
            if (count($enrollments) > 0) {
                $this->DATA["remarks"] = "success";
                $this->DATA["message"] = "Successfully found.";
                $fees = [];
                foreach ($enrollments as $enrollment) {
                    $request["student_id"] = $enrollment;
                    $items = $this->student($request)->getData()->data->items;
                    foreach ($items as $item) {
                        $fees[] = $item;
                    }
                }
                $this->DATA["data"]["items"] = $fees;
            } else {
                $this->DATA["remarks"] = "warning";
                $this->DATA["message"] = "No enrolled student found.";
            }
        }

        return response()->json($this->DATA);
    }

    public function student(Request $request)
    {
        if ($request->has("student_id") && $request->student_id) {
            $student_id = User::where("uuid", $request->student_id)->value("id");
            if ($student_id) {
                $wheres = [
                    ["enrollments.student_id", $student_id],
                    ["enrollments.is_deleted", 0],
                    ["enrollment_fees.is_deleted", 0],
                    // ["payments.is_deleted", 0],
                ];
                if ($request->has("school_year") && $request->school_year) {
                    $wheres[] = ["school_year.uuid", $request->school_year];
                }

                $fees = Enrollments::where($wheres)
                    ->select([
                        "users.first_name",
                        "fees.name",
                        "enrollment_fees.uuid as _uuid",
                        "enrollment_fees.amount",
                        "enrollment_fees.is_installment",
                        "enrollment_fees.downpayment",
                        "enrollment_fees.monthly",
                        "enrollment_fees.months",
                        "enrollment_fees.due_at",
                        "enrollment_fees.due_every",
                        \DB::raw('COALESCE(SUM(payments.amount), 0) as total_payments'),
                    ])
                    ->join("users", "users.id", "=", "enrollments.student_id")
                    ->join("enrollment_fees", 'enrollments.id', '=', 'enrollment_fees.enrollment_id')
                    ->join("fees", "fees.id", "=", "enrollment_fees.fee_id")
                    ->join("school_year", "school_year.id", "=", "enrollments.school_year_id")
                    ->leftJoin("payments", "payments.enrollment_fee_id", "=", "enrollment_fees.id")
                    ->groupBy([
                        "users.first_name",
                        'fees.name',
                        "enrollment_fees.uuid",
                        'enrollment_fees.amount',
                        'enrollment_fees.is_installment',
                        'enrollment_fees.downpayment',
                        'enrollment_fees.monthly',
                        'enrollment_fees.months',
                        'enrollment_fees.due_at',
                        'enrollment_fees.due_every',
                    ])
                    ->get();

                // Now you can calculate the remaining balance for each fee
                foreach ($fees as $fee) {
                    $totalPaymentsMade = $fee->total_payments;
                    if ($fee->is_installment) {
                        $totalAmountDue = $fee->downpayment + ($fee->monthly * $fee->months);

                        // Calculate the remaining balance
                        $remainingBalance = $totalAmountDue - $totalPaymentsMade;

                        // Add the remaining balance to the fee object
                        $fee->remaining_balance = $remainingBalance;

                        // Determine number of months passed
                        $first_due_date = Carbon::parse($fee->due_at);
                        $coming_due_date = Carbon::now()->setDay($fee->due_every);

                        if ($first_due_date <= $coming_due_date) {
                            $monthsPassed = $first_due_date->diffInMonths($coming_due_date) + 1;
                            $monthsPassed = $monthsPassed > $fee->months ? $fee->months : $monthsPassed;

                            $currentDueAmount = $totalPaymentsMade - ($fee->downpayment + ($fee->monthly * $monthsPassed));

                            $fee->paid_months = 0;
                            if (floatval($totalPaymentsMade) > floatval($fee->downpayment)) {
                                $installmentPayment = floatval($totalPaymentsMade) - floatval($fee->downpayment);
                                if (floatval($installmentPayment) >= floatval($fee->monthly)) {
                                    $fee->paid_months = floor(floatval($installmentPayment) / floatval($fee->monthly));
                                }
                            }
                            if ($currentDueAmount > 0) {
                                $currentDueAmount = 0;
                            }
                        } else {
                            $currentDueAmount = 0;
                        }
                    } else {
                        $totalAmountDue = $fee->amount;
                        // Calculate the remaining balance
                        $remainingBalance = $totalAmountDue - $totalPaymentsMade;

                        // Add the remaining balance to the fee object
                        $fee->remaining_balance = $remainingBalance;
                        $currentDueAmount = $remainingBalance;
                    }

                    // Add the current due amount to the fee object
                    $fee->current_due_amount = abs($currentDueAmount);
                    $fee->payments_made = $totalPaymentsMade;
                }

                if (count($fees) > 0) {
                    $this->DATA["remarks"] = "success";
                    $this->DATA["message"] = "Enrollment Fees successfully found.";
                    $this->DATA["data"]["items"] = $fees;
                } else {
                    $this->DATA["remarks"] = "warning";
                    $this->DATA["message"] = "No Enrollment Fees found.";
                }
            }
        }

        return response()->json($this->DATA);
    }
}
