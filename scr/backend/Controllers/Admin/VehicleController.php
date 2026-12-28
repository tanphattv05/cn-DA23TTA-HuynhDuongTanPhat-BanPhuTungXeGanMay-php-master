<?php
namespace MotoParts\App\Controllers\Admin;
use MotoParts\App\Models\Vehicle;
use MotoParts\App\Core\View;
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

final class VehicleController
{
    private Vehicle $model;
    private const RETURN_RULES=['q'=>'text:100','parent'=>'id','page'=>'page'];
    public function __construct()
    {
        global $conn,$baseUrl;
        require_once dirname(__DIR__,2).'/Support/Admin/product-bootstrap.php';
        require_once dirname(__DIR__,2).'/Support/Admin/return-state.php';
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
        $labels=['brands'=>'Hãng xe','models'=>'Dòng xe']; $pageTitle='Quản lý '.$labels[$kind];
        // Phase 56: ['type' => 'success'|'danger', 'message' => ...]; anything else is ignored.
        $flash=$_SESSION['vehicle_message']??null;unset($_SESSION['vehicle_message']);
        $message=is_array($flash)&&isset($flash['message'])&&is_string($flash['message'])?['type'=>($flash['type']??'')==='success'?'success':'danger','message'=>$flash['message']]:null;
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
        // Phase 54: current list state, sent back by every POST form and kept by the edit link.
        $returnState=admin_return_state(['q'=>$q,'parent'=>$kind==='models'?(string)$parent:'','page'=>(string)$listing['page']],self::RETURN_RULES);
        $csrfToken=$_SESSION['csrf_token'];
        View::admin('admin/vehicles/index',compact('kind','labels','pageTitle','message','data','error','options','listing','q','parent','returnState','csrfToken'));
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
            // Phase 59: Admin only hides, never deletes; "hide" / "show" now exist for brands and models.
            if ($operation==='delete') throw new \DomainException('Không được xóa hãng xe hoặc dòng xe. Hãy bấm "Ẩn" để không hiển thị ở trang bán hàng.');
            if (!in_array($operation,['save','hide','show'],true)) throw new \DomainException('Thao tác không hợp lệ.');
            $raw=product_text($_POST,'id');$id=$this->id($raw);
            if (!isset($_POST['id'])||!is_string($_POST['id'])||($raw!==''&&!$id)||($operation!=='save'&&!$id)) throw new \DomainException('Mã không hợp lệ.');
            $label=$kind==='models'?'dòng xe':'hãng xe';
            if ($operation==='hide'||$operation==='show') {
                $name=$this->model->setHidden($kind,$id,$operation==='hide');
                $this->flash('success',($operation==='hide'?'Đã ẩn ':'Đã hiện lại ').$label.' "'.$name.'".');
            } else {
                $value=product_text($_POST,'value');$parent=$this->id($_POST['parent']??null)??0;
                if ($operation==='save') {
                    if (!mb_check_encoding($value,'UTF-8')) throw new \DomainException('Dữ liệu không hợp lệ.');
                    $_SESSION['vehicle_old']=['kind'=>$kind,'data'=>['id'=>$id??'','value'=>mb_substr($value,0,101,'UTF-8'),'parent'=>$parent]];
                    if ($value===''||mb_strlen($value,'UTF-8')>100) throw new \DomainException('Tên bắt buộc, tối đa 100 ký tự.');
                    if ($kind==='models'&&!$parent) throw new \DomainException('Vui lòng chọn hãng xe hợp lệ.');
                }
                $this->model->write($kind,$id,$value,$parent);
                unset($_SESSION['vehicle_old']);
                $this->flash('success',($id?'Đã cập nhật ':'Đã thêm ').$label.' "'.$value.'".');
            }
        } catch (\DomainException $e) {$this->flash('danger',$e->getMessage());}
        catch (\mysqli_sql_exception $e) {$this->flash('danger',match($e->getCode()){1062=>'Tên đã tồn tại.',1452=>'Hãng xe không tồn tại.',default=>'Không thể lưu dữ liệu. Vui lòng thử lại sau.'});}
        catch (\Throwable $e) {$this->flash('danger','Không thể lưu dữ liệu. Vui lòng thử lại sau.');}
        product_redirect($this->returnPath($kind));
    }
    // Phase 56: one-time message shown after the redirect (green on success, red on error).
    private function flash(string $type,string $message): void
    {
        $_SESSION['vehicle_message']=['type'=>$type==='success'?'success':'danger','message'=>$message];
    }
    // Phase 54: back to the page being viewed (type, q, parent, page). A page past the end (for example
    // a renamed row no longer matches the search) falls back to the last page that still has rows.
    private function returnPath(string $kind): string
    {
        $state=admin_return_state($_POST['return']??null,self::RETURN_RULES);
        if ($kind!=='models') unset($state['parent']);
        if (isset($state['page'])) {
            try {
                $page=$this->model->listing($kind,$state['q']??'',$state['parent']??0,$state['page'])['page'];
                if ($page>1) $state['page']=$page; else unset($state['page']);
            } catch (\Throwable $e) {}
        }
        return admin_return_path('vehicles.php',['type'=>$kind]+$state);
    }
}
