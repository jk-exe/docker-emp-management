<?php
namespace App\Services;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use App\Repositories\SrsDocumentRepository;
use App\Repositories\SrsDocumentContentRepository;
use App\Services\Gemini;
use App\Repositories\AiResponseRepository;
class ProjectService{
    private $srsDocument;
    private $srsDocumentContent;
    private $gemini;
    private $aiResponse;
    public function __construct(SrsDocumentRepository $srsDocument, SrsDocumentContentRepository $srsDocumentContent,Gemini $gemini,AiResponseRepository $aiResponse)
    {
        $this->srsDocument = $srsDocument;
        $this->srsDocumentContent=$srsDocumentContent;
        $this->gemini=$gemini;
        $this->aiResponse=$aiResponse;
    }
    public function saveProject(Request $req){

    }
    public function saveAiResponse($aiResponse){
        $insertId =  DB::table('project')->insertGetId([
            'projectTitle'=>$aiResponse['projectName'],
            'details'=>$aiResponse['description']
        ]);
        //$update = DB::table('project')
    }
    public function checkSrsFieExist($id){
        return $this->srsDocument->checkExisting(array('id'=>$id));
    }
    public function saveChunks($content,$srsId){
        $chunkIndex=0;
        $insertData=array();
        if(!empty($content) && (int)$srsId > 0 ){
            
            foreach($content['chunks'] as $val){
                $insertData[]=array(
                    'chunkIndex'=>++$chunkIndex,
                    'content'=>$val,
                    'srsDocumentId'=>$srsId
                    );
            }
        }
        DB::beginTransaction();
        try{
            $this->srsDocumentContent->delete(array('srsDocumentId'=>$srsId));
            $result = $this->srsDocumentContent->save($insertData);
            DB::commit();
        }catch(\Throwable $e){
             DB::rollBack();
             \Log::error('srs document content save error',$e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Something went wrong'
            ], 500);
        }
        
        return $result;
    }
    public function fetchPolishContentFromGemini($where){
        $alreadyExist=$this->aiResponse->fetch($where['srsDocumentId']);
        if($alreadyExist){
           return $alreadyExist->responseJson;
        }
        $chunks =  $this->srsDocumentContent->fetch($where);
        $fullContent="";
        $prompt="";
        if(empty($chunks))
            throw new \Exception("Chunk not found");
        try{
            if($chunks){
            $fullContent = implode("\n\n", $chunks->pluck('content')->toArray());
            }
          
$prompt = <<<'PROMPT'
You are an expert Software Requirement Specification (SRS) analyst,
technical project architect, and project resource planning specialist.

Analyze the SRS document provided below.

Your goal is to extract structured project information for an
AI-powered Project Resource Allocation Dashboard.

IMPORTANT: Accuracy is more important than completeness.
Never present assumptions as facts.

--------------------------------------------------
1. PROJECT OVERVIEW
--------------------------------------------------

Extract:
- Project name
- Short project description
- Main objectives and scope

Rules:
- Preserve the original meaning of the SRS.
- Write concise descriptions suitable for dashboard display.
- Do not add features or business goals that are not supported
  by the document.

--------------------------------------------------
2. TECHNICAL STACK
--------------------------------------------------

Extract technologies explicitly mentioned in the SRS, including:
- Programming languages
- Backend technologies and frameworks
- Frontend technologies and frameworks
- Databases
- Cloud and DevOps technologies
- Testing frameworks and development tools
- APIs and integration technologies

STRICT RULES:
- technicalStack must be a FLAT ARRAY OF STRINGS.
- Each element must contain exactly one technology.
- Do not return objects or nested arrays.
- Do not include category names.
- Remove duplicates.
- Preserve technology names and versions as stated.
- Do not assume technologies based on common industry practices.
- Do not add technologies simply because they are commonly used
  with another technology.
- If a technology is not explicitly mentioned, do not include it
  in technicalStack.
- If no technologies are found, return [].

Also extract:
- inferredTechnologies: technologies reasonably implied by
  requirements but not explicitly mentioned.
- recommendedTechnologies: optional technologies suggested
  as potential implementation choices.

Never mix inferred or recommended technologies into technicalStack.
Do not present recommendations as mandatory requirements.

--------------------------------------------------
3. FUNCTIONAL MODULES
--------------------------------------------------

Extract:
- Module name
- Short description
- Key functional requirements
- Reference section if available

Rules:
- Group requirements under their appropriate modules.
- Preserve the original meaning of each requirement.
- Do not merge separate requirements.
- Do not duplicate requirements.
- Do not invent modules.
- Preserve section references wherever available.
- If a requirement is ambiguous, mention it in reviewRequired.

--------------------------------------------------
4. RESOURCE ALLOCATION PROFILES
--------------------------------------------------

Identify the human resource roles required to deliver the project.

Extract:
- Role name
- Required technical and functional skills
- Preferred skills
- Minimum experience
- Number of employees needed

IMPORTANT RULES:

1. If roles or staffing numbers are explicitly specified in the
   SRS, extract them as explicit project requirements.

2. If the SRS does not specify staffing roles but project scope
   provides sufficient information, you may recommend suitable
   resource profiles based on the actual project requirements.

3. Clearly identify each profile as:
   - EXPLICIT: Directly specified in the SRS.
   - INFERRED: Recommended based on the project scope.

4. For inferred roles:
   - Explain briefly why the role is needed.
   - Do not claim that the SRS explicitly requested that role.
   - Do not invent employee counts.
   - Set membersNeeded to null unless explicitly specified.

5. Separate required skills from preferred skills.

6. Prefer concrete, standardized technical skill names.
   Examples: Angular, TypeScript, PHP, Lumen, MySQL,
   REST API, Docker.

7. Do not treat generic responsibilities such as planning,
   coordination or communication as technical skills.

8. Do not invent minimum experience.
   Return null when it is not specified.

--------------------------------------------------
5. NON-FUNCTIONAL REQUIREMENTS
--------------------------------------------------

Extract:
- Performance
- Security
- Availability
- Scalability
- Reliability
- Backup and disaster recovery
- Usability
- Maintainability
- Compatibility
- Portability
- Data integrity
- Privacy
- Other explicitly specified constraints

Rules:
- Preserve measurable values and targets exactly.
- Do not invent performance metrics, percentages or SLAs.
- Keep descriptions concise without losing technical meaning.
- Do not duplicate functional requirements here.

--------------------------------------------------
6. COMPLIANCE AND SECURITY
--------------------------------------------------

Extract explicitly mentioned:
- Regulatory compliance standards such as HIPAA and GDPR.
- Security standards such as SOC 2 and OWASP.
- Coding standards such as PSR-12.
- Security protocols such as HTTPS/TLS.
- Encryption and authentication mechanisms.

Rules:
- Do not assume compliance with any standard.
- Do not classify a security mechanism as a regulatory
  compliance certification.
- Preserve the exact standard or technology name.
- Keep complianceStandards and securityControls separate.

--------------------------------------------------
7. REQUIREMENT SUMMARY
--------------------------------------------------

Extract:
- Total functional requirements.
- Total non-functional requirements.
- Required team size.

Rules:
- Do not estimate or guess counts.
- Counts must correspond to the extracted arrays.
- requiredTeamSize must only represent an explicitly
  specified staffing total.
- If information cannot be established, return null.

The backend will independently calculate all dashboard
counts from the extracted arrays.

--------------------------------------------------
8. EXECUTIVE SCOPE AND PRIMARY OBJECTIVES
--------------------------------------------------

Extract the main business objective and project scope.

Return:
- Objective heading
- Concise objective description

Rules:
- Focus on the primary business purpose.
- Do not repeat every individual functional requirement.
- Do not invent objectives.

---------------------------
9. SOFTWARE ARCHITECTURE
---------------------------

Identify the architectural pattern used by the project.

Consider patterns such as:
- Layered Architecture
- Microservices Architecture
- Monolithic Architecture
- Event-Driven Architecture
- Client-Server Architecture
- MVC Architecture
- Serverless Architecture
- Hexagonal Architecture

STRICT RULES:
- Identify an architecture only when supported by the SRS.
- Distinguish explicitly mentioned architecture from inferred architecture.
- Do not assume that a technology stack determines the architecture.
- If architecture is unclear, return NOT_SPECIFIED.
- If inferred, provide the evidence and reasoning.
- Do not confuse architectural patterns with design patterns.

--------------------------------------------------
10. REVIEW REQUIRED
--------------------------------------------------

Identify information requiring human verification, including:
- Ambiguous requirements.
- Missing technical details.
- Unclear staffing information.
- Inferred resource profiles.
- Conflicting or incomplete information.
- Unclear technology requirements.

Return an array of concise review messages.

Do not flag information as missing if it is clearly available
in the SRS.

--------------------------------------------------
GLOBAL EXTRACTION RULES
--------------------------------------------------

1. Use only the supplied SRS as the factual source.
2. Never invent project details, technologies, skills,
   experience, staffing numbers or requirements.
3. Clearly distinguish explicit facts from AI inferences
   and recommendations.
4. Preserve technical terminology and version numbers.
5. Use null for unavailable scalar values.
6. Use [] for unavailable arrays.
7. Do not return fabricated values to fill empty sections.
8. Avoid duplicate requirements, objectives and skills.
9. Keep all descriptions suitable for dashboard display.
10. Return valid JSON only.
11. Do not return Markdown fences or explanations outside JSON.
12. Follow the expected JSON structure and data types exactly.

--------------------------------------------------
EXPECTED JSON FORMAT
--------------------------------------------------

{
  "projectOverview": {
    "projectName": "",
    "description": "",
    "objectives": []
  },
  "primaryObjectives": [
    {
      "heading": "",
      "description": ""
    }
  ],
  "technicalStack": [],
  "inferredTechnologies": [],
  "recommendedTechnologies": [],
  "functionalModules": [
    {
      "moduleName": "",
      "description": "",
      "requirements": [],
      "referenceSection": null
    }
  ],
  "resourceProfiles": [
    {
      "role": "",
      "requiredSkills": [],
      "preferredSkills": [],
      "minimumExperience": null,
      "membersNeeded": null,
      "sourceType": "EXPLICIT",
      "basis": ""
    }
  ],
  "nonFunctionalRequirements": [
    {
      "category": "",
      "description": ""
    }
  ],
  "complianceStandards": [],
  "securityControls": [],
  "requirementSummary": {
    "functionalRequirementsCount": null,
    "nonFunctionalRequirementsCount": null,
    "requiredTeamSize": null
  },
  "reviewRequired": []
}
PROMPT;

$prompt .= "\n\nSRS DOCUMENT:\n" . $chunks;
   
         $aiResponse = $this->gemini->chat($prompt);
         $aiResult = json_decode($aiResponse);
         $insert = $this->aiResponse->save(array('srsDocumentId'=>$where['srsDocumentId'],'responseJson'=>$aiResponse));
         return $aiResult;

        }catch(\Throwable $t){
            \Log::error('get gemini model response error',['error'=>$t->getMessage()]);
            return response()->json([
            'status'=>false,
            'message'=>'Something went wrong'
         ],500);
        }
        
        
          
         }
       
            
        //return $fullContent;
    
}

?>