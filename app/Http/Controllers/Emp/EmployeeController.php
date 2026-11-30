<?php
namespace App\Http\Controllers\Emp;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use PhpParser\Node\Stmt\TryCatch;
use App\Models\Employee;
use Aws\S3\S3Client;
use Illuminate\Validation\Rule;
use App\Services\RabbitMQService;
use App\Services\EmployeeService;
use App\Services\Gemini;
use App\Services\EmbeddingService;
class EmployeeController extends Controller{
    protected $rabbitMQ;
    protected $empService;
    protected $gservice;
    protected $embeded;
  public function __construct(RabbitMQService $rabbitMQ, EmployeeService $empService, Gemini $gservice, EmbeddingService $embeded)
    {
        $this->rabbitMQ = $rabbitMQ;
        $this->empService = $empService;
        $this->gservice=$gservice;
        $this->embeded=$embeded;
    }

 public function save(Request $req){
    try{
       $post = $req->all();
       $empId=isset($post['id']) ? (int)$post['id']:0;
       $step=isset($post['step'])?(int)$post['step']:0;
       $profileImage=$req->file('profileImage') ?? null;
      
       $empRuleByStep=[
            1=> [
                 'empName'      => 'required|string|max:100',
                 'emailId'      => [
                 'required',
                 'email',
                 'max:150',
                 Rule::unique('employee', 'emailId')->ignore($empId)
                ],
                'mobileNo' => [
                               'required',
                                'string',
                                 'max:15',
                           Rule::unique('employee', 'mobileNo')->ignore($empId)
                        ],
                 'address' => 'required|string',
                'gender' => 'required|integer|in:1,2,3',
                'dob' => 'required|date',
                'profileImage'=>'sometimes|image|mimes:jpeg,jpg,png,webp|max:2048'
                ],
            2=>[
                'doj' => 'required|date',
                'departmentId' => 'required|integer|exists:department,id',
                'designationId' => 'required|integer|exists:designation,id',
                'status' => 'required|integer|in:0,1',
                ],
            3=>[
                'primarySkills' => 'required|min:1',
                'primarySkills.*' => 'required|integer|distinct|exists:skillmaster,id',
                'secondrySkills' => 'required',
                'secondrySkills.*' => 'required|integer|distinct|exists:skillmaster,id',
            ],
            4=>[
                'education' => 'required|integer|exists:education,id',
                'certifications' => 'nullable',
                'certifications.*' => 'required|string|max:150',
            ]
       ];
       $customeMessage=[
        'empName.required'      => 'Employee Name is required.',
        'empName.string'        => 'Employee Name must be a valid text.',
        'empName.max'           => 'Employee Name cannot exceed 100 characters.',
        'emailId.required'      => 'Email ID is required.',
        'emailId.email'         => 'Please enter a valid Email ID.',
        'emailId.max'           => 'Email ID cannot exceed 150 characters.',
        'emailId.unique'        => 'Email ID already exist.',
        'mobileNo.required'     => 'Mobile Number is required.',
        'mobileNo.max'          => 'Mobile Number cannot exceed 15 characters.',
        'address.required'      => 'Address is required.',
        'departmentId.required' => 'Department is required.',
        'departmentId.integer'  => 'Department ID must be a valid number.',
        'departmentId.exists'   => 'Selected Department does not exist.',
        'status.required'       => 'Status is required.',
        'status.integer'        => 'Status must be a valid number.',
        'status.in'             => 'Status must be either Active or Inactive.',
        'designationId.required'=>'Designation is required',
        'education.required'=>'Edcation is required',
        'dob.required'=>'Date of Birth is required',
        'doj.required'=>'Date of joining is required',
        'secondrySkills.required'=>'Secondary skills are required',
        'primarySkills.required'=>'Primary skills are required',
        'designationId.exists' => 'Selected designation does not exist.',
        'primarySkills.*.exists' => 'Selected primary skill does not exist.',
        'secondrySkills.*.exists' => 'Selected secondary skill does not exist.',
        ];
       
         if (!isset($empRuleByStep[$step])) {
                return response()->json([
                    'ad'=>$req,
                    'status' => false,
                    'message' => 'Invalid step',
                ], 422);
            }
       $validator=Validator::make($post,$empRuleByStep[$step],$customeMessage);
        if($validator->fails()){
        return response()->json([
        'status' => false,
        'errors' => $validator->errors()
        ], 422);
        }
    
        $employee = DB::transaction(function() use($req,$empId,$step,$profileImage){
            if($empId > 0 )
            {
               $employee = Employee::find($empId);
                if (!$employee) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Employee not found'
                    ], 404);
                }
                $updateAry=[
                    'empName'      => $req->empName,
                    'emailId'      => $req->emailId,
                    'mobileNo'     => $req->mobileNo,
                    'address'      => $req->address,
                    'departmentId' => (int)$req->departmentId,
                    'status'       => (int)$req->status,
                    'designationId'=>(int)$req->designationId,
                    'dob'=>$req->dob,
                    'education'=>(int)$req->education,
                    'gender'=>(int)$req->gender,

                ];
                if($step==2){
                    $updateAry['doj']=$req->doj;
                }
                if($employee->appStatus==0){
                    $updateAry['step']=(int)$step;
                    $updateAry['appStatus']=$step==4?1:0;
                }
                 $employee->update($updateAry);
            }else{
                   $employee = Employee::create([
                    'empName'      => $req->empName,
                    'emailId'      => $req->emailId,
                    'mobileNo'     => $req->mobileNo,
                    'address'      => $req->address,
                    'departmentId' => (int)$req->departmentId,
                    'status'       => (int)$req->status,
                    'designationId'=>(int)$req->designationId,
                    'dob'=>$req->dob ?? null,
                    'doj'=>!empty($req->doj) ? $req->doj : null,
                    'education'=>(int)$req->education,
                    'gender'=>(int)$req->gender,
                    'step'=>(int)$step
                ]);
                }
            //upload image if available//
            if($profileImage && $employee->id){
                $folder = storage_path('employee');
                if(!is_dir($folder)){
                    mkdir($folder,0777);
                }
            $filename = bin2hex(random_bytes(16)) . '.' .strtolower($profileImage->getClientOriginalExtension());
            $profileImage->move($folder, $filename);
            DB::table('employee')
                ->where('id', $employee->id)
                ->update([
                    'profileImg' => $filename
                ]);
            }
            if($empId>0){
                if($step==3){
                     $empSkillsSave = $this->empService->saveSkills($employee->id,$req);
                }
            if($step==4){
                 $empCertificationSave=$this->empService->saveCertifications($employee->id,$req);
            }
            
            }
            
            return $employee;
        });
      return response()->json([
            'status'  => true,
            'message' =>$this->getmessage($step),
            'data'    => $employee
        ], $empId > 0 ? 200 : 201);
    }catch(\Throwable $e){
        \Log::error('Employee API Error', [
            'message' => $e->getMessage(),
            'file'    => $e->getFile(),
            'line'    => $e->getLine()
            //'trace'   => $e->getTraceAsString()
            ]);

        return response()->json([
            'status' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
 }
 public function fetch(Request $req){
    try{
        $empId = $req->input('id',0);
        $designations=array();
        $departments = DB::table('department')
                        ->where('deletedFlag', 0)
                        ->pluck('departMentName', 'id')
                        ->toArray();
        $designations = DB::table('designation')
                        ->where('deletedFlag', 0)
                        ->pluck('designationTitle', 'id')
                        ->toArray(); 
               
    $query=DB::table('employee as e')
        ->select('e.empName','e.emailId','e.mobileNo','e.id','e.address','e.departmentId','e.status','e.designationId','e.dob','e.doj','e.gender','e.education','e.appStatus','e.profileImg','e.step')
        ->where('e.deletedFlag',0);
        if($empId  > 0 ){
        $query->where('e.id',$empId);
        }
        $totalRecord=$query->count();
        $perpage=(int)$req->input('perpage') ? (int)$req->input('perpage') :10;
        $totalPages=ceil($totalRecord/$perpage);
        //$offset = (int)$req->input("page") ? (int)$req->input("page") : 0;
        $limit = (int)$req->input("limit") ? (int)$req->input("limit") : $totalRecord;

        $page = (int) $req->input('page', 1);
        $perpage = (int) $req->input('perpage', 10);

        $offset = ($page - 1) * $perpage;
        $result=$query->orderBy('id','desc')->offset($offset)->limit($perpage)->get();
        $result=$result->map(function($employee)use($departments,$designations){
            $employee->department = $departments[$employee->departmentId] ?? null;
            $employee->designation=$designations[$employee->designationId] ?? null;
            $employee->dojtoview=!empty($employee->doj)?date('d M ,Y',strtotime($employee->doj)):null;
            $employee->appStatusText=$employee->appStatus==0?"Draft":"";
            return $employee;
        });
        //add skills when empid is given//
        if($empId > 0 && $result->isNotEmpty()){
            $skills = DB::table('employeeskills as es')
                ->join('skillmaster as sm', 'sm.id', '=', 'es.skillId')
                ->where('es.empId', $empId)
                ->select(
                    'sm.id',
                    'es.skillType',
                    'sm.skillName'
                )
                ->get();
            $certifications = DB::table('employeecertifications as es')
                ->where('es.empId', $empId)
                ->select(
                    'es.certificationDetails'
                )
                ->get();
                $result = $result->map(function($employee)use($certifications,$skills){
                $employee->certifications=$certifications;
                $employee->skills=$skills;
                return $employee;
            });
            }
            
        
        return response()->json([
            'status'=>'200',
            'total'=>$totalRecord,
            'totalPages'=>$totalPages,
            'perpage'=>$perpage,
            'data'=>$result,
        ]);
    }catch(\Throwable $e){
          \Log::error('Employee API Error', [
            'message' => $e->getMessage(),
            'file'    => $e->getFile(),
            'line'    => $e->getLine(),
            'trace'   => $e->getTraceAsString()
        ]);

        return response()->json([
            'status' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
 }
   
 public function fetchDepartments(Request $req){
     $departments = DB::table('department')
                    ->select('departmentName','id')
                    ->where('deletedFlag', 0)
                    ->orderBy('departMentName','asc')
                    ->get();  
     return response()->json([
            'status'=>'200',
            'data'=>$departments,
        ]);
 }
 public function export(Request $req){
    $result= DB::table('employee')->where('deletedFlag',0)->count();
    $fileName='export_'.date('Ymd').'.csv';
    $insert = DB::table('export_jobs')->insertGetId([
        'file_name'=>$fileName,
        'total_records'=>$result,
        'processed_records'=>0,
        'status'=>"processing"
        ]);
    if($insert > 0 ){
        // Send job to RabbitMQ
        $this->rabbitMQ->send('employee_export', [
            'exportId' => $insert
        ]);

        return response()->json([
            'status' => true,
            'exportId' => $insert,
            'message' => 'Export started'
        ]);
    }
 }
 public function showProgress(Request $req){
    try{
        $exportId = (int)$req->input('exportId');
        if($exportId < 0 ){
             return response()->json([
            'status' => false,
            'message' => 'Invalid export id'
        ], 500);
        }
        $progressData=DB::table('export_jobs')->where('id',$exportId)->first();
        return response()->json([
            'file_name'=>$progressData->file_name,
            'job_status'=>$progressData->status,
            'processed_records'=>$progressData->processed_records,
            'total_records'=>$progressData->total_records,
            'complete_percent'=>$progressData->complete_percent
        ]);
    }catch( \Throwable $e){
         \Log::error($e->getMessage());

        return response()->json([
            'status' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
 }
 public function download(Request $req)
    {
        // Prevent directory traversal
       $filename = basename($req->fileName);

$path = storage_path('exports/' . $filename);

        if (!file_exists($path) || !is_file($path)) {
            return response()->json([
                'status' => false,
                'message' => 'File not found',
                'f'=>$filename,
                'p'=>$path
            ], 404);
        }

        return response()->download($path);
    }

    //repository based api//
    public function fetchAllEmployee(Request $req){
       try{
        $employees =  $this->empService->fetchAll($req);
        return response()->json([
        'status' => true,
        'data' => $employees
    ]);
       }catch(\Throwable $e){
        \Log::error('Employee fetch failed', [
            'error' => $e->getMessage()
        ]);

        return response()->json([
            'status' => false,
            'message' => 'Something went wrong'
        ], 500);
       }
    }

public function callai(Request $req)
{
    try {
        // 1. Get the user's original question
        $msg = trim((string) $req->input('message', ''));

        if ($msg === '') {
            return response()->json([
                'status' => false,
                'message' => 'Message is required'
            ], 400);
        }

        // 2. Send only the question to Gemini.
        // Gemini service will decide whether to call a PHP function.
        $result = $this->gservice->chat($msg);

        // 3. Return Gemini's final response
        return response()->json([
            'status' => true,
            'data' => $result
        ]);

    } catch (\Throwable $e) {

        \Log::error('call gemini failed', [
            'error' => $e->getMessage()
        ]);

        return response()->json([
            'status' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
}

    public function callaiBkup(Request $req){
    try{
        $msg = trim($req->input('message'));
          // Fetch actual data from MySQL
        $total = DB::table('employee')->count();
        $employees=$this->empService->fetchAll($req);
       // return $employees;
        $prompt = "You are an employee data assistant.
                    Use the employee dataset below to answer the user's question.
                    Rules:
                    - Use only the supplied dataset.
                    - Search names, emails, mobile numbers and department names.
                    - For exact matches, return the actual database values.
                    - Never invent employee information.
                    - If no matching employee exists, say no match was found.
                    - If multiple employees match, list all matching employees.

                Employee dataset:
                " . json_encode($employees, JSON_UNESCAPED_UNICODE)
                . "

            User question:
            " . $msg;

        $result = $this->gservice->chat($prompt);
        return response()->json([
        'status' => true,
        'data' => $result
    ]);
    }catch(\Throwable $e){
         \Log::error('call gemini failed', [
            'error' => $e->getMessage(),
            'f'=> $e->getFile(),
            'line'=> $e->getLine(),
            'code'=>$e->getCode()
        ]);
        return response()->json([
            'status' => false,
            'message' => 'Something went wrong',
            'error' => $e->getMessage(),
            'f'=> $e->getFile(),
            'line'=> $e->getLine(),
            'code'=>$e->getCode()
        ], 500);
    }
    }
    public function makevector()
    {
        $text = 'Employee Name: Rahul Sharma
        Email: rahul@example.com
        Department: IT';
        $vector = $this->embeded->embed($text);
        $firstfive=array_slice($vector, 0, 5);
        print_r($firstfive);
        echo 'Vector dimensions: ' . count($vector) . PHP_EOL;
    }

    public function searchQdrant(Request $req){
        $question = trim($req->input('message'));
        if($question===''){
           return response()->json([
                'status' => false,
                'message' => 'Question is required'
            ], 422);
        }
        $result=$this->embeded->search($question);
        return response()->json([
                'status' => false,
                'data' => $result
        ],200);
    }
    public function getmessage($step){
        $stepwiseMessage=[
            1=>'Personal Details Saved Successfully',
            2=>'Work Details Saved Successfully',
            3=>'Skills & Expertise Saved Successfully',
            4=>'Additional Details Saved'
        ];
     return $stepwiseMessage[$step] ?? 'Updated Successfully';
    }
    public function profileImage($filename)
{
    $filename = basename($filename);
    $path = storage_path('employee/' . $filename);

    if (!file_exists($path)) {
        return response()->json([
            'message' => 'Image not found'
        ], 404);
    }

    return response()->make(
        file_get_contents($path),
        200,
        [
            'Content-Type' => mime_content_type($path)
        ]
    );
}

}


?>