<?php
namespace MotoParts\App\Models;
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

final class Vehicle
{
    // Phase 26: vehicle years were removed; compatibility is per model.
    public const TYPES = ['brands'=>['hang_xe','name',null], 'models'=>['dong_xe','name','brand_id']];
    public function __construct(private \mysqli $db) {}
    private function query(string $sql, string $types='', array $values=[]): \mysqli_stmt
    {
        $stmt=$this->db->prepare($sql);
        if ($types!=='') $stmt->bind_param($types,...$values);
        $stmt->execute(); return $stmt;
    }
    public function options(string $kind): array
    {
        if ($kind==='models') return $this->query('SELECT id,name FROM hang_xe ORDER BY name,id')->get_result()->fetch_all(MYSQLI_ASSOC);
        return [];
    }
    public function compatibilityOptions(): array
    {
        // Phase 47: hidden models stay selectable in Admin; model_hidden marks them "(đang ẩn)".
        // Phase 59: same for hidden brands (brand_hidden).
        return $this->query('SELECT b.id AS brand_id,b.name AS brand_name,b.is_hidden AS brand_hidden,m.id AS model_id,m.name AS model_name,m.is_hidden AS model_hidden FROM hang_xe b JOIN dong_xe m ON m.brand_id=b.id ORDER BY b.name,b.id,m.name,m.id')->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    public function compatibility(int $productId): array
    {
        $selected=[];
        $rows=$this->query('SELECT m.brand_id,m.id FROM xe_tuong_thich c JOIN dong_xe m ON m.id=c.vehicle_model_id WHERE c.product_id=?','i',[$productId])->get_result();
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
            if (!$this->query('SELECT id FROM hang_xe WHERE id=? LOCK IN SHARE MODE','i',[(int)$brand])->get_result()->fetch_assoc()) throw new \RuntimeException('Hãng xe không tồn tại.');
            foreach ($this->query('SELECT id FROM dong_xe WHERE brand_id=? LOCK IN SHARE MODE','i',[(int)$brand])->get_result() as $row) $ids[(int)$row['id']]=true;
        }
        foreach ($selected as $brand=>$models) foreach ($models as $model) {
            $row=$this->query('SELECT m.id FROM dong_xe m JOIN hang_xe b ON b.id=m.brand_id WHERE m.id=? AND b.id=? LOCK IN SHARE MODE','ii',[(int)$model,(int)$brand])->get_result()->fetch_assoc();
            if (!$row) throw new \RuntimeException('Dòng xe không tồn tại hoặc không thuộc hãng xe đã chọn.');
            $ids[(int)$model]=true;
        }
        $this->query('DELETE FROM xe_tuong_thich WHERE product_id=?','i',[$productId]);
        foreach (array_keys($ids) as $model) $this->query('INSERT INTO xe_tuong_thich(product_id,vehicle_model_id) VALUES(?,?)','ii',[$productId,$model]);
    }
    public function listing(string $kind,string $q,int $parent,int $page): array
    {
        [$table,$field,$fk]=self::TYPES[$kind];
        $where=" WHERE CAST(v.$field AS CHAR) LIKE ? ESCAPE '!'";
        $values=['%'.strtr($q,['!'=>'!!','%'=>'!%','_'=>'!_']).'%']; $types='s';
        if ($fk && $parent) {$where.=" AND v.$fk=?";$types.='i';$values[]=$parent;}
        $total=(int)$this->query("SELECT COUNT(*) FROM $table v".$where,$types,$values)->get_result()->fetch_row()[0];
        $pages=max(1,(int)ceil($total/10));$page=min($page,$pages);
        $join=$kind==='models'?' JOIN hang_xe b ON b.id=v.brand_id':'';
        // Phase 59: parent_hidden marks the models of a hidden brand in the list.
        $parentColumns=$kind==='models'?'b.name AS parent_name, b.is_hidden AS parent_hidden':"'' AS parent_name, 0 AS parent_hidden";
        $rows=$this->query("SELECT v.*, $parentColumns FROM $table v".$join.$where.' ORDER BY v.id DESC LIMIT 10 OFFSET ?',$types.'i',[...$values,($page-1)*10])->get_result()->fetch_all(MYSQLI_ASSOC);
        return compact('rows','page','pages','total');
    }
    public function find(string $kind,int $id): ?array
    {
        $table=self::TYPES[$kind][0];
        return $this->query("SELECT * FROM $table WHERE id=?",'i',[$id])->get_result()->fetch_assoc();
    }
    // Phase 47: hide (1) or show (0) a model on the storefront; product links are kept. Returns the name.
    // Phase 59: brands too (a hidden brand hides all its models on the storefront). Table from the allowlist.
    public function setHidden(string $kind,int $id,bool $hidden): string
    {
        $table=self::TYPES[$kind][0];
        $this->db->begin_transaction();
        try {
            $row=$this->query("SELECT name FROM $table WHERE id=? FOR UPDATE",'i',[$id])->get_result()->fetch_assoc();
            if (!$row) throw new \DomainException('Bản ghi không tồn tại.');
            $this->query("UPDATE $table SET is_hidden=? WHERE id=?",'ii',[$hidden?1:0,$id]);
            $this->db->commit();
            return (string)$row['name'];
        } catch (\Throwable $e) { $this->db->rollback(); throw $e; }
    }
    // Phase 59: add or edit only. Admin never deletes brands/models ("Ẩn" replaces "Xóa").
    public function write(string $kind,?int $id,string $value,int $parent): void
    {
        [$table,$field,$fk]=self::TYPES[$kind];
        $this->db->begin_transaction();
        try {
            if ($id && !$this->query("SELECT id FROM $table WHERE id=? FOR UPDATE",'i',[$id])->get_result()->fetch_assoc()) throw new \DomainException('Bản ghi không tồn tại.');
            if ($fk) {
                if (!$this->query('SELECT id FROM hang_xe WHERE id=? LOCK IN SHARE MODE','i',[$parent])->get_result()->fetch_assoc()) throw new \DomainException('Hãng xe không tồn tại.');
            }
            $duplicate="SELECT id FROM $table WHERE $field=? AND id<>?".($fk?" AND $fk=?":'');
            if ($this->query($duplicate,$fk?'sii':'si',$fk?[$value,$id??0,$parent]:[$value,$id??0])->get_result()->fetch_assoc()) throw new \DomainException('Tên đã tồn tại trong phạm vi này.');
            if ($id) $this->query("UPDATE $table SET $field=?".($fk?", $fk=?":'').' WHERE id=?',$fk?'sii':'si',$fk?[$value,$parent,$id]:[$value,$id]);
            else $this->query("INSERT INTO $table ($field".($fk?",$fk":'').') VALUES (?'.($fk?',?':'').')',$fk?'si':'s',$fk?[$value,$parent]:[$value]);
            $this->db->commit();
        } catch (\Throwable $e) { $this->db->rollback(); throw $e; }
    }
}
