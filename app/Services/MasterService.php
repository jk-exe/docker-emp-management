<?php
namespace App\Services;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Repositories\SkillRepository;
use App\Repositories\DesignationRepository;
use App\Repositories\EducationRepository;
class MasterService{
private $skillRepository;
private $desigRepository;
private $educationRepository;
public function __construct(SkillRepository $skillRepository,DesignationRepository $desigRepository, EducationRepository $educationRepository)
{
    $this->skillRepository=$skillRepository;
    $this->desigRepository=$desigRepository;
    $this->educationRepository=$educationRepository;
}
public function getSkills(){
    return $this->skillRepository->getAllSkills();
}
public function getDesignation(){
    return $this->desigRepository->getAllDesignation();
}
public function getEducation(){
    return $this->educationRepository->getAllEducation();
}
}

?>