<?php
namespace MotoParts\App\Models;
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

final class Vehicle
{
    // Phase 26: vehicle years were removed; compatibility is per model.
    public const TYPES = ['brands'=>['vehicle_brands','name',null], 'models'=>['vehicle_models','name','brand_id']];
    public function __construct(private \mysqli $db) {}
    private function query(string $sql, string $types='', array $values=[]): \mysqli_stmt
    {
        $stmt=$this->db->prepare($sql);
        if ($types!=='') $stmt->bind_param($types,...$values);
        $stmt->execute(); return $stmt;
    }
    public function options(string $kind): array
    {
        if ($kind==='models') return $this->query('SELECT id,name FROM vehicle_brands ORDER BY name,id')->get_result()->fetch_all(MYSQLI_ASSOC);
        return [];
    }
    public function compatibilityOptions(): array
    {
        return $this->query('SELECT b.id AS brand_id,b.name AS brand_name,m.id AS model_id,m.name AS model_name FROM vehicle_brands b JOIN vehicle_models m ON m.brand_id=b.id ORDER BY b.name,b.id,m.name,m.id')->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    public function compatibility(int $productId): array
    {
        $selected=[];
        $rows=$this->query('SELECT m.brand_id,m.id FROM product_vehicle_compatibility c JOIN vehicle_models m ON m.id=c.vehicle_model_id WHERE c.product_id=?','i',[$productId])->get_result();
        foreach ($rows as $row) $selected[$row['brand_id']][]=(string)$row['id'];
        return $selected;
    }
    // Caller owns the product transaction. $selected is [brand => [model, ...]]; $allBrands are
    // brands whose "Chọn cả hãng" box was ticked (every current model of the brand). The whole
    // hierarchy is validated under shared locks before the links are replaced.
    public function replaceCompatibility(int $productId,array $selected,array $allBrands=[]): void
    {
        $ids=[];
        foreach ($allBrands as $brand) {
            if (!$this->query('SELECT id FROM vehicle_brands WHERE id=? LOCK IN SHARE MODE','i',[(int)$brand])->get_result()->fetch_assoc()) throw new \RuntimeException('Hãng xe không tồn tại.');
            foreach ($this->query('SELECT id FROM vehicle_models WHERE brand_id=? LOCK IN SHARE MODE','i',[(int)$brand])->get_result() as $row) $ids[(int)$row['id']]=true;
        }
        foreach ($selected as $brand=>$models) foreach ($models as $model) {
            $row=$this->query('SELECT m.id FROM vehicle_models m JOIN vehicle_brands b ON b.id=m.brand_id WHERE m.id=? AND b.id=? LOCK IN SHARE MODE','ii',[(int)$model,(int)$brand])->get_result()->fetch_assoc();
            if (!$row) throw new \RuntimeException('Dòng xe không tồn tại hoặc không thuộc hãng xe đã chọn.');
            $ids[(int)$model]=true;
        }
        $this->query('DELETE FROM product_vehicle_compatibility WHERE product_id=?','i',[$productId]);
        foreach (array_keys($ids) as $model) $this->query('INSERT INTO product_vehicle_compatibility(product_id,vehicle_model_id) VALUES(?,?)','ii',[$productId,$model]);
    }
    public function listing(string $kind,string $q,int $parent,int $page): array
    {
        [$table,$field,$fk]=self::TYPES[$kind];
        $where=" WHERE CAST(v.$field AS CHAR) LIKE ? ESCAPE '!'";
        $values=['%'.strtr($q,['!'=>'!!','%'=>'!%','_'=>'!_']).'%']; $types='s';
        if ($fk && $parent) {$where.=" AND v.$fk=?";$types.='i';$values[]=$parent;}
        $total=(int)$this->query("SELECT COUNT(*) FROM $table v".$where,$types,$values)->get_result()->fetch_row()[0];
        $pages=max(1,(int)ceil($total/10));$page=min($page,$pages);
        $join=$kind==='models'?' JOIN vehicle_brands b ON b.id=v.brand_id':'';
        $label=$kind==='models'?'b.name':"''";
        $rows=$this->query("SELECT v.*, $label AS parent_name FROM $table v".$join.$where.' ORDER BY v.id DESC LIMIT 10 OFFSET ?',$types.'i',[...$values,($page-1)*10])->get_result()->fetch_all(MYSQLI_ASSOC);
        return compact('rows','page','pages','total');
    }
    public function find(string $kind,int $id): ?array
    {
        $table=self::TYPES[$kind][0];
        return $this->query("SELECT * FROM $table WHERE id=?",'i',[$id])->get_result()->fetch_assoc();
    }
    public function write(string $kind,?int $id,string $value,int $parent,bool $delete): void
    {
        [$table,$field,$fk]=self::TYPES[$kind];
        $this->db->begin_transaction();
        try {
            if ($id && !$this->query("SELECT id FROM $table WHERE id=? FOR UPDATE",'i',[$id])->get_result()->fetch_assoc()) throw new \DomainException('Bản ghi không tồn tại.');
            if ($delete) {
                if (!$id) throw new \DomainException('Mã không hợp lệ.');
                if ($kind==='models') {
                    // Name the dependency clearly; the locked count matches what blocks the delete.
                    $used=(int)$this->query('SELECT COUNT(DISTINCT product_id) FROM product_vehicle_compatibility WHERE vehicle_model_id=? LOCK IN SHARE MODE','i',[$id])->get_result()->fetch_row()[0];
                    if ($used>0) {
                        $name=(string)$this->query('SELECT name FROM vehicle_models WHERE id=?','i',[$id])->get_result()->fetch_row()[0];
                        throw new \DomainException('Không thể xóa dòng xe "'.$name.'": đang có '.$used.' sản phẩm được gán. Bỏ gán dòng xe này trong các sản phẩm trước khi xóa.');
                    }
                }
                // RESTRICT foreign keys also protect against concurrent dependency inserts.
                $this->query("DELETE FROM $table WHERE id=?",'i',[$id]);
            } else {
                if ($fk) {
                    if (!$this->query('SELECT id FROM vehicle_brands WHERE id=? LOCK IN SHARE MODE','i',[$parent])->get_result()->fetch_assoc()) throw new \DomainException('Hãng xe không tồn tại.');
                }
                $duplicate="SELECT id FROM $table WHERE $field=? AND id<>?".($fk?" AND $fk=?":'');
                if ($this->query($duplicate,$fk?'sii':'si',$fk?[$value,$id??0,$parent]:[$value,$id??0])->get_result()->fetch_assoc()) throw new \DomainException('Tên đã tồn tại trong phạm vi này.');
                if ($id) $this->query("UPDATE $table SET $field=?".($fk?", $fk=?":'').' WHERE id=?',$fk?'sii':'si',$fk?[$value,$parent,$id]:[$value,$id]);
                else $this->query("INSERT INTO $table ($field".($fk?",$fk":'').') VALUES (?'.($fk?',?':'').')',$fk?'si':'s',$fk?[$value,$parent]:[$value]);
            }
            $this->db->commit();
        } catch (\Throwable $e) { $this->db->rollback(); throw $e; }
    }
}
