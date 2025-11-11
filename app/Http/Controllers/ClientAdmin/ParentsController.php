<?php

namespace App\Http\Controllers\ClientAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreParentRequest;
use App\Http\Requests\UpdateParentRequest;
use App\Services\ParentService;
use App\Models\Parents;
use App\Models\User;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Exception;

class ParentsController extends Controller
{
    protected $mainModel;
    protected $mainTbl;
    protected $title;

    protected $parentService;

    public function __construct(ParentService $parentService)
    {
        $this->parentService = $parentService;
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
        $parents = Parents::with('user')
            ->where('is_deleted', 0)
            ->whereHas('user', function ($query) {
                $query->where('Profile', 1)->where('is_deleted', 0);
            })
            ->select([
                'uuid AS _uuid',
                DB::raw("CONCAT(last_name, ', ', first_name) as name"),
                DB::raw('CONCAT_WS(" | ", telephone, cellphone) AS contacts'),
                'email',
                'is_active',
                DB::raw('(SELECT email_verified_at FROM users WHERE users.id = parent_infos.user_id) as email_verified_at'),
            ])
            ->get()
            ->map(function ($parent) {
                $parent->is_verified = $parent->email_verified_at ? true : false;
                unset($parent->email_verified_at);
                return $parent;
            });

        if ($parents->isNotEmpty()) {
            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data found successfully!";
            $this->DATA["data"]["items"] = $parents;
            $this->DATA["data"]["tbl"] = array_search($this->mainModel, $this->MODELS ?? []);
        }

        return response()->json($this->DATA);
    }

    public function loadItem(Request $request)
    {
        if ($request->has('id')) {
            $parent = Parents::with('user')
                ->where('uuid', $request->id)
                ->where('is_deleted', 0)
                ->first();

            if ($parent) {
                $this->DATA["remarks"] = "success";
                $this->DATA["message"] = "Data found successfully!";
                $this->DATA["data"]["item"] = [
                    '_uuid' => $parent->uuid,
                    'is_active' => $parent->is_active,
                    'occupation' => $parent->occupation,
                    'username' => $parent->user->username,
                    'last_name' => $parent->user->last_name,
                    'first_name' => $parent->user->first_name,
                    'middle_name' => $parent->user->middle_name,
                    'email' => $parent->user->email,
                    'tel_no' => $parent->user->tel_no,
                    'cp_no' => $parent->user->cp_no,
                    'gender' => $parent->gender,
                    'civil_status' => $parent->civil_status,
                    'house_no' => $parent->house_no,
                    'street_name' => $parent->street_name,
                    'barangay' => $parent->barangay,
                    'city' => $parent->city,
                    'province' => $parent->province,
                    'suffix' => $parent->suffix,
                ];
            }
        }

        return response()->json($this->DATA);
    }

    public function saveData(Request $request)
    {
        $requestId = Str::uuid();

        Log::info('Parent save request data', [
            'request_id' => $requestId,
            'data' => $request->all(),
        ]);

        try {
            if ($request->has('id') && $request->id) {
                // Update existing parent
                $validated = app(UpdateParentRequest::class)->validated();
                $parent = $this->parentService->update($request->id, $validated);
                $message = "Parent updated successfully.";
            } else {
                // Create new parent
                $validated = app(StoreParentRequest::class)->validated();
                $parent = $this->parentService->create($validated);
                $message = "Parent created successfully.";
            }

            return response()->json([
                'remarks' => 'success',
                'message' => $message,
                'data' => [
                    'item' => [
                        '_uuid' => $parent->uuid,
                        'first_name' => $parent->first_name,
                        'last_name' => $parent->last_name,
                        'email' => $parent->email,
                        'is_active' => $parent->is_active,
                        'is_verified' => $parent->user->email_verified_at ? true : false,
                    ],
                ],
            ]);
        } catch (Exception $e) {
            Log::error('Parent save failed', [
                'user_id' => auth()->id(),
                'request_id' => $requestId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'remarks' => 'error',
                'message' => 'An error occurred while saving the parent. Please try again.',
                'request_id' => $requestId,
            ], 500);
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
