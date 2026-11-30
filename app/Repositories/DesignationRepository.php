<?php
namespace App\Repositories;
use Illuminate\Support\Facades\DB;
class DesignationRepository{
    protected $table = "designation";
    protected $primaryId="id";
    public function getAllDesignation(){
        return DB::table($this->table)
                ->where('deletedFlag',0)
                ->select('id','designationTitle')
                ->orderBy('designationTitle','asc')
                ->get();
    }
}
?>