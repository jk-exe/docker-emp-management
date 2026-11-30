<?php
namespace App\Repositories;
use Illuminate\Support\Facades\DB;
class EducationRepository{
    protected $table="education";
    protected $primaryId="id";
    
    public function getAllEducation()
    {
        return DB::table($this->table)->where('deletedFlag',0)->select('id','qualification')->get();
    }
}

?>