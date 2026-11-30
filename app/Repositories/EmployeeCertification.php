<?php
namespace App\Repositories;
use Illuminate\Support\Facades\DB;
class EmployeeCertification{
    protected $table = "employeecertifications";
    protected $primaryId="id";

    public function save(array $data){
        return DB::table($this->table)->insert($data);
    }
    public function delete($empId){
        return DB::table($this->table)->where('empId',$empId)->delete();
    }

}

?>