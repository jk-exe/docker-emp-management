<?php
namespace App\Repositories;
use Illuminate\Support\Facades\DB;
class SrsDocumentContentRepository{
    protected $table = 'srs-document-content';
    protected $primaryId='id';
    
    public function save($data){
    return DB::table($this->table)->insert($data);
    }
     public function delete($where)
    {
        return DB::table($this->table)->where($where)->where($this->primaryId,'>',0)->delete();
    }
    public function fetch($where){
        return DB::table($this->table)->where($where)->select('chunkIndex','content')->get();
    }
}
?>