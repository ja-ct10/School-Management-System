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
                    $this->mainTbl . '.marriage_at',
                    $this->mainTbl . '.place_of_marriage',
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
        // Validate the request data
        $validator = \Validator::make($request->all(), $this->mainModel::rules($request->id), $this->mainModel::$messages);
        if ($validator->fails()) {
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        $mop_id = MOP::where('uuid', $request->mode_of_payment)->value('id');

        // Handle file upload for proof of payment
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
