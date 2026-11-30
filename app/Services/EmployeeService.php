<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Repositories\EmployeeRepository;
use App\Repositories\EmployeeSkill;
use App\Repositories\EmployeeCertification;
use App\Repositories\DesignationRepository;
use Illuminate\Support\Facades\DB;
class EmployeeService
{

    protected $employeeRepository;
    protected $empSkill;
    protected $empCertification;
    protected $designationRepository;

    public function __construct(
        EmployeeRepository $employeeRepository,
        EmployeeSkill $empSkill,
        EmployeeCertification $empCertification,
        DesignationRepository $designationRepository
    ) {
        $this->employeeRepository = $employeeRepository;
        $this->empSkill = $empSkill;
        $this->empCertification=$empCertification;
        $this->designationRepository=$designationRepository;
    }
    public function fetchAll(Request $req)
{
    $employees = $this->employeeRepository->getAllEmployee();
    $departments = $this->employeeRepository->getAllDepartment();
    $designations = $this->designationRepository->getAllDesignation();

    if ($employees && $employees->isNotEmpty()) {

        // Get all employee IDs
        $empIds = $employees->pluck('id')->toArray();

        // Fetch all employee skills
        $skills = DB::table('employeeskills as es')
            ->join('skillmaster as sm', 'sm.id', '=', 'es.skillId')
            ->whereIn('es.empId', $empIds)
            ->select(
                'es.empId',
                'sm.id',
                'es.skillType',
                'sm.skillName'
            )
            ->get()
            ->groupBy('empId');

        // Fetch all employee certifications
        $certifications = DB::table('employeecertifications as ec')
            ->whereIn('ec.empId', $empIds)
            ->select(
                'ec.empId',
                'ec.certificationDetails'
            )
            ->get()
            ->groupBy('empId');

        // Attach department, designation, skills and certifications
        foreach ($employees as $employee) {

            $employee->departmentName = $departments[$employee->departmentId] ?? null;
            $employee->designationName = $designations[$employee->designationId] ?? null;
            $employeeSkills = $skills->get($employee->id, collect());
            $employee->primarySkills = $employeeSkills
                        ->where('skillType', 1)
                        ->map(fn($skill) => $skill->skillName)
                        ->values();

            $employee->secondrySkills = $employeeSkills
                    ->where('skillType', 2)
                     ->map(fn($skill) => $skill->skillName)
                    ->values();
            $employee->certifications = $certifications
                ->get($employee->id, collect())
                ->map(function ($certification) {
                    return [
                        'certificationDetails' =>
                            $certification->certificationDetails
                    ];
                })
                ->values();
        }
        return $employees;
    }

    return [];
}
    public function saveSkills(int $empId,object $empSkill){
        $empSkills=array();
        if(!empty($empId) && !empty($empSkill)){
            $this->empSkill->delete($empId);
            $empPrimarySkills = json_decode($empSkill->primarySkills,true);
            $empSecondSkills=json_decode($empSkill->secondrySkills,true);
            foreach($empPrimarySkills as $e){
                $empSkills[]=array('empId'=>$empId,'skillId'=>$e,'skillType'=>1,'createdDate'=>date('Y-m-d H:i:s'));
            }
            foreach($empSecondSkills as $e){
                $empSkills[]=array('empId'=>$empId,'skillId'=>$e,'skillType'=>2,'createdDate'=>date('Y-m-d H:i:s'));
            }
        }
      if(!empty($empSkills)){
        return $this->empSkill->save($empSkills);
      }
    }
    public function saveCertifications($empId,Request $req){
      $certificationArray=array();
      $certificationPost = json_decode($req->certifications,true);
      if(!empty($empId) && !empty($req->certifications)){
        $this->empCertification->delete($empId);
        foreach($certificationPost as $cert){
            $certificationArray[]=array('empId'=>$empId,'certificationDetails'=>$cert,'createdDate'=>date('Y-m-d H:i:s'));
        }
        return $this->empCertification->save($certificationArray);
      }
    }
    public function searchEmployee(Array $args){
    
    }
}
