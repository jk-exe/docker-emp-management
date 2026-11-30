<?php
namespace App\Http\Controllers\Master;
use App\Services\MasterService;
use Illuminate\Http\Response;
use Illuminate\Http\Request;

class MasterController{

private $masterService;
public function __construct(MasterService $masterService)
{
    $this->masterService = $masterService;
}
public function getSkills(Request $req){
    try{
     return response()->json([
        'data'=>$this->masterService->getSkills(),
        'status'=>true
        ],200);
    }catch(\Throwable $e){
         \Log::error('Skills fetch failed', [
            'error' => $e->getMessage()
        ]);

        return response()->json([
            'status' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
}
public function getDesignation(Request $req){
     try{
     return response()->json([
        'data'=>$this->masterService->getDesignation(),
        'status'=>true
        ],200);
    }catch(\Throwable $e){
         \Log::error('Designation fetch failed', [
            'error' => $e->getMessage()
        ]);

        return response()->json([
            'status' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
    }
    public function getEducation(Request $req){
     try{
     return response()->json([
        'data'=>$this->masterService->getEducation(),
        'status'=>true
        ],200);
    }catch(\Throwable $e){
         \Log::error('Designation fetch failed', [
            'error' => $e->getMessage()
        ]);

        return response()->json([
            'status' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
    }
    
}

?>