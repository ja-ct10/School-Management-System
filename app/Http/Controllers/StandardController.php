<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\SchoolYears;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class StandardController extends Controller
{
    public function logout()
    {
        Auth::logout();
        return redirect('/login');
    }
    public function activate(Request $request)
    {
        DB::beginTransaction();
        $model = $this->MODELS[$request->model];
        $uuid = $request->id;
        $this->DATA["data"]["model"] = $model;
        try {

            $modelInfo = $model::where('uuid', $uuid)->first();
            $this->DATA["data"]["modelInfo"] = $modelInfo;
            if ($modelInfo) {
                $modelInfo->is_active = $request->is_active;
                $modelInfo->save();

                $user = null;
                if (method_exists($modelInfo, 'user')) {
                    $user = $modelInfo->user;
                } elseif (method_exists($modelInfo, 'parent')) {
                    $user = $modelInfo->parent;
                }

                if ($user) {
                    $userInfo = User::find($user->id);
                    if ($userInfo) {
                        $userInfo->is_active = $request->is_active;
                        $userInfo->save();
                    }
                }
            }
            $this->DATA["remarks"] = "success";
            $message = ($request->is_active) ? "activate" : "inactive";
            $this->DATA["message"] = "Data successfully tag " . $message . " in database!";
            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    public function lists(Request $request)
    {
        if ($request->has("lists")) {
            $controllerPath = "App\Http\Controllers";
            $lists = [
                "parent_infos"         => $controllerPath . "\\ParentsController",
                "users"             => $controllerPath . "\\UsersController",
                // others to follow
            ];
            foreach ($request->lists as $list) {
                $controller = new $lists[$list]();
                $this->DATA["data"]["options"][$list] = $controller->selectOptions();
                $this->DATA["remarks"] = "success";
            }
        }
        return response()->json($this->DATA);
    }

    public function schoolYearOptions()
    {
        return SchoolYears::where("is_deleted", 0)
            ->select(["uuid as _uuid", "name", "is_active", "default"])
            ->orderByDesc("name")
            ->get();
    }
}
