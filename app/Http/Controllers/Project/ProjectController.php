<?php

namespace App\Http\Controllers\Project;

use Illuminate\Http\Request;
use AWS\CRT\HTTP\Response;
use App\Services\DocumentParser;
use App\Services\Gemini;
use Throwable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Services\ProjectService;
use Exception;

class ProjectController
{

    private $documentParser;
    private $gemini;
    private $projectService;
    public function __construct(DocumentParser $documentParser, Gemini $gemini, ProjectService $projectService)
    {
        $this->documentParser = $documentParser;
        $this->gemini = $gemini;
        $this->projectService = $projectService;
    }
    public function uploadSrsDocument(Request $req)
    {
        try {
            $rules = [
                'srsFile' => 'required|file|mimes:pdf|max:10240'
            ];

            $messages = [
                'srsFile.required' => 'SRS File is required',
                'srsFile.file' => 'Please upload a valid file',
                'srsFile.mimes' => 'Only PDF files are allowed',
                'srsFile.max' => 'SRS File maximum size is 10MB'
            ];

            $validator = Validator::make($req->all(), $rules, $messages);
            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validator->errors()
                ], 422);
            }
            $result=$this->documentParser->uploadAndSaveSrs($req->file('srsFile'));
            return response()->json([
                'status' => true,
                'data' => $result
            ],200);
        } catch (\Throwable $e) {
            \Log::error('Project SRS document error', [
                'error' => $e->getMessage()
            ]);
            return response()->json([
                'status' => false,
                'message' => 'Something went wrong'
            ], 500);
        }
    }
    /**
     * function to extract text from uploaded document
     * and saved it in database and send to model
     */
    public function extractTextFromFile(Request $req)
    {
        try{
            $srsId = (int)$req->input('srsId');
            $fileData=$this->projectService->checkSrsFieExist($srsId);
            if(!$fileData){
                throw new \Exception('Srs file not found');
            }
            $result = $this->documentParser->extractText($fileData->fileName);
            if(empty($result)){
                 return response()->json([
                'status' => false,
                'message'=>'srs document not extracted'
            ], 400);
            }
            $this->projectService->saveChunks($result,$srsId);
            return response()->json([
                'status' => true,
                'result'=>$result
            ], 200);
           
        }catch(\Throwable $e){
             \Log::error('Project SRS document extraction error', [
                'error' => $e->getMessage()
            ]);
            return response()->json([
                'status' => false,
                'message' => 'Something went wrong'
            ], 500);
        }     
        
    }
     /**
     * Request prompt to gemini to return polish content
     */
     public function polishContentByGemini(Request $req){
        try{
            $srsId = (int)$req->input('srsId');
            if($srsId < 0 ){
              throw new \Exception("srs id not found");
            }
            $polishContent = $this->projectService->fetchPolishContentFromGemini(array('srsDocumentId'=>$srsId));
            return response()->json([
                'status'=>true,
                'result'=>!empty($polishContent)? json_decode($polishContent):null
            ],200);
            }catch(\Throwable $e){
                \Log::error("ai response error",[
                'error' => $e->getMessage(),
                'file'    => $e->getFile(),
                'line'    => $e->getLine()
            ]);
                return response()->json([
                'status'=>false,
                'message'=>'Something went wrong'
            ],500);
        }   
     }
}
