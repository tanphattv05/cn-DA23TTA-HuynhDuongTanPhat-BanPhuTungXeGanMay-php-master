<?php
namespace MotoParts\App\Controllers\Admin;
use MotoParts\App\Models\Vehicle;
use MotoParts\App\Core\View;
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

final class VehicleController
{
    private Vehicle $model;
    public function __construct()
    {
        global $conn,$baseUrl;
        require_once dirname(__DIR__,2).'/Support/Admin/product-bootstrap.php';
        $this->model=new Vehicle($conn);
    }
    private function id($value): ?int
    {
        if (!is_string($value) || !preg_match('/\A[1-9][0-9]{0,9}\z/',$value)) return null;
        return filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]])?:null;
    }
    public function index(): void
    {
        $kind=product_text($_GET,'type') ?: 'brands';
        if (!isset(Vehicle::TYPES[$kind])) { http_response_code(404); exit('Không tìm thấy loại dữ liệu.'); }
        $labels=['brands'=>'Hãng xe','models'=>'Dòng xe','years'=>'Đời xe']; $pageTitle='Quản lý '.$labels[$kind];
        $message=$_SESSION['vehicle_message']??'';unset($_SESSION['vehicle_message']);
        $data=['id'=>'','value'=>'','parent'=>''];$error='';$options=[];$listing=['rows'=>[],'total'=>0,'page'=>1,'pages'=>1];
        $q=mb_substr(product_text($_GET,'q'),0,100,'UTF-8'); $parent=$this->id($_GET['parent']??null)??0; $page=$this->id($_GET['page']??null)??1;
        try {
            $options=$this->model->options($kind);$listing=$this->model->listing($kind,$q,$parent,$page);
            if (isset($_GET['id'])) {
                $id=$this->id($_GET['id']);$row=$id?$this->model->find($kind,$id):null;
                if (!$row) {http_response_code(404);$error='Không tìm thấy bản ghi cần sửa.';}
                else {$meta=Vehicle::TYPES[$kind];$data=['id'=>$id,'value'=>$row[$meta[1]],'parent'=>$meta[2]?$row[$meta[2]]:''];}
            }
        } catch (\Throwable $e) {http_response_code(503);$error='Không thể tải dữ liệu xe. Vui lòng thử lại sau.';}
        $old=$_SESSION['vehicle_old']??null;unset($_SESSION['vehicle_old']);
        if ($old && $old['kind']===$kind && !$error) $data=$old['data'];
        $csrfToken=$_SESSION['csrf_token']; $maxYear=(int)date('Y')+1;
        View::admin('admin/vehicles/index',compact('kind','labels','pageTitle','message','data','error','options','listing','q','parent','csrfToken','maxYear'));
    }
    public function save(): void
    {
        if ($_SERVER['REQUEST_METHOD']!=='POST') {http_response_code(405);header('Allow: POST');exit('Chỉ chấp nhận POST.');}
        $kind=product_text($_POST,'type');
        if (!isset(Vehicle::TYPES[$kind])) {http_response_code(400);exit('Loại dữ liệu không hợp lệ.');}
        unset($_SESSION['vehicle_old']);
        try {
            $token=$_POST['csrf_token']??null;
            if (!is_string($token)||!hash_equals($_SESSION['csrf_token'],$token)) throw new \DomainException('Phiên gửi biểu mẫu không hợp lệ.');
            $operation=product_text($_POST,'operation');
            if (!in_array($operation,['save','delete'],true)) throw new \DomainException('Thao tác không hợp lệ.');
            $raw=product_text($_POST,'id');$id=$this->id($raw);
            if (!isset($_POST['id'])||!is_string($_POST['id'])||($raw!==''&&!$id)||($operation==='delete'&&!$id)) throw new \DomainException('Mã không hợp lệ.');
            $value=product_text($_POST,'value');$parent=$this->id($_POST['parent']??null)??0;
            if ($operation==='save') {
                if (!mb_check_encoding($value,'UTF-8')) throw new \DomainException('Dữ liệu không hợp lệ.');
                $_SESSION['vehicle_old']=['kind'=>$kind,'data'=>['id'=>$id??'','value'=>mb_substr($value,0,101,'UTF-8'),'parent'=>$parent]];
                if ($kind==='years') {
                    if (!preg_match('/\A[0-9]{4}\z/',$value)||(int)$value<1900||(int)$value>(int)date('Y')+1) throw new \DomainException('Năm phải từ 1900 đến năm hiện tại + 1.');
                } elseif ($value===''||mb_strlen($value,'UTF-8')>100) throw new \DomainException('Tên bắt buộc, tối đa 100 ký tự.');
                if ($kind!=='brands'&&!$parent) throw new \DomainException('Vui lòng chọn hãng hoặc dòng xe hợp lệ.');
            }
            $this->model->write($kind,$id,$value,$parent,$operation==='delete');
            unset($_SESSION['vehicle_old']); $_SESSION['vehicle_message']='Đã lưu thay đổi thành công.';
        } catch (\DomainException $e) {$_SESSION['vehicle_message']=$e->getMessage();}
        catch (\mysqli_sql_exception $e) {$_SESSION['vehicle_message']=match($e->getCode()){1062=>'Tên hoặc năm đã tồn tại.',1451=>'Không thể xóa dữ liệu đang được sử dụng hoặc có quan hệ phụ thuộc.',1452=>'Hãng hoặc dòng xe không tồn tại.',default=>'Không thể lưu dữ liệu. Vui lòng thử lại sau.'};}
        catch (\Throwable $e) {$_SESSION['vehicle_message']='Không thể lưu dữ liệu. Vui lòng thử lại sau.';}
        product_redirect('vehicles.php?type='.$kind);
    }
}
