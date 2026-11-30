<?php

namespace App\Http\Controllers\Task;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Task\TaskService;

class TaskController extends Controller{
private $taskService;

 public function __construct(taskService $taskService) {
$this->taskService = $taskService;
}
public function save(Request $req){
     $post = $req->all();
     $rules=[
        'title'=>'required|string'
     ];
     $messages=['title.required'=>'title is required'];
     $validator = Validator::make($post,$rules,$messages);
     if($validator->fails()){
            return response()->json([
                'errors'=>$validator->errors(),
                'status'=>422
            ],422);
        }
    try {

        $id = DB::table('tasklist')->insertGetId([
            'title' => $this->taskService->trimText($req->input('title'))
        ]);

        return response()->json([
            'message' => 'Task added successfully',
            'id' => $id,
            'status' => 200
        ], 200);

    } catch (\Exception $e) {

        return response()->json([
            'message' => 'Something went wrong while adding task',
            'error' => $e->getMessage(),
            'status' => 500
        ], 500);
    }
}
public function fetch(Request $req){
   try{
     $taskId = $req->input('id',0);
    $query=DB::table('tasklist')->where('deletedFlag',0);
    if($taskId>0)
    {
        $query->where('id',$taskId);
    }
    $result=$query->orderBy('id','desc')->get();
    return response()->json(
        [
            'data'=>$result,
            'status'=>'200',
            'total'=>$result->count()
        ],200);
   }catch(\Exception $e){
    \Log::error('Task fetch failed', [
            'error' => $e->getMessage(),
            'taskId' => $taskId ?? 0
        ]);

        return response()->json([
            'data' => [],
            'message' => 'Something went wrong while fetching tasks',
            'status' => 500
        ], 500);
   }
}
public function delete(Request $req)
{
    $taskId = (int) $req->input('id', 0);

    if ($taskId <= 0) {
        return response()->json([
            'message' => 'Task ID is required',
            'status' => 422
        ], 422);
    }

    try {
        $task = DB::table('tasklist')
            ->where('id', $taskId)
            ->where('deletedFlag', 0)
            ->first();

        if (!$task) {
            return response()->json([
                'message' => 'Task not found',
                'status' => 404
            ], 404);
        }

        DB::table('tasklist')
            ->where('id', $taskId)
            ->update([
                'deletedFlag' => 1
            ]);

        return response()->json([
            'message' => 'Task deleted successfully',
            'status' => 200
        ], 200);

    } catch (\Exception $e) {

        \Log::error('Task delete failed', [
            'taskId' => $taskId,
            'error' => $e->getMessage()
        ]);

        return response()->json([
            'message' => 'Something went wrong while deleting task',
            'status' => 500
        ], 500);
    }
}
}

?>